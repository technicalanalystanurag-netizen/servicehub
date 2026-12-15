import { spawn, spawnSync } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { existsSync, rmSync, writeFileSync } from 'node:fs';
import net from 'node:net';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

import {
    assertPortAvailable,
    assertQaPassword,
    probeQaRuntime,
    readEnvValue,
    removeArtifacts,
    sleepSync,
    sqliteSidecarPaths,
} from './disposable-runtime.mjs';
import {
    DEFAULT_QA_LIFECYCLE_TRACKING_CODE,
    requireQaLifecycleTrackingCode,
} from './fixture-pin.mjs';

/**
 * Runs the Playwright E2E suite against a disposable QA runtime:
 * serve.mjs boots on a fresh temporary SQLite database plus a fresh
 * `storage/qa-e2e-<uuid>` directory (migrate + qa:seed), Playwright runs
 * against it, and both artifacts are removed afterwards.
 *
 * Usage:
 *   node e2e-tests/support/run-disposable.mjs [playwright args...]
 *   node e2e-tests/support/run-disposable.mjs e2e-tests/digital-cafe-lifecycle.spec.ts
 *
 * Guarantees:
 * - the server, the temporary SQLite database and the disposable storage root
 *   are always torn down, including on spawn, readiness or test failures;
 * - the runner can only ever drive the server it started itself;
 * - readiness probing is bounded, so a hung server cannot hang the runner;
 * - Windows file-handle locks are retried instead of aborting the cleanup;
 * - a runner that is killed outright still cannot leave an orphaned QA server
 *   behind, because serve.mjs watches the runner's heartbeat and stops itself.
 */

const LOOPBACK_HOSTS = new Set(['127.0.0.1', 'localhost', '::1', '[::1]']);
/**
 * Upper bound for the whole startup window of the disposable QA server.
 *
 * The window covers more than the HTTP probe: the server wrapper first runs
 * every migration and then the QA seeder before the PHP server starts to
 * answer requests. On a busy machine that bootstrap alone can take several
 * minutes, so the deadline is generous while the individual probe stays
 * short and bounded (see READY_PROBE_TIMEOUT_MS).
 */
const READY_TIMEOUT_MS = 420_000;
const READY_PROBE_TIMEOUT_MS = 5_000;
const READY_PROBE_INTERVAL_MS = 1_000;
const HEARTBEAT_INTERVAL_MS = 2_000;
const CLEANUP_RETRY_BASE_MS = 200;
/** Upper bound for waiting until a child process has really exited. */
const PROCESS_EXIT_TIMEOUT_MS = 10_000;
/**
 * Upper bound for the server wrapper's own shutdown.
 *
 * serve.mjs watches the runner's heartbeat and stops its PHP server when the
 * heartbeat goes stale or disappears, so the runner waits for that orderly
 * shutdown instead of force-killing the wrapper and orphaning the PHP process
 * behind `php artisan serve`.
 */
const SERVER_SHUTDOWN_TIMEOUT_MS = 20_000;
/**
 * Upper bound for the whole Playwright run.
 *
 * Playwright's own per-test timeout does not cover the non-test phases (global
 * setup, the global teardown, a hung reporter or a browser that never dies),
 * so the run is bounded from the outside as well: the CLI receives a global
 * timeout and the runner stops waiting a minute later.
 */
const PLAYWRIGHT_RUN_TIMEOUT_MS = Number(
  process.env.PLAYWRIGHT_RUN_TIMEOUT_MS ?? 45 * 60 * 1000,
);
/** Grace period between Playwright's global timeout and the runner's own. */
const PLAYWRIGHT_EXIT_GRACE_MS = 60_000;

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const envPath = resolve(projectRoot, '.env');

/**
 * A random free port keeps the disposable runtime isolated: on Windows two
 * `php artisan serve` processes can silently double-bind the same port, and
 * connections then race between them (one serving the persistent QA
 * database, the other refusing), which corrupts test determinism.
 */
function getFreePort() {
  return new Promise((resolvePort, rejectPort) => {
    const probe = net.createServer();
    probe.unref();
    probe.on('error', rejectPort);
    probe.listen(0, '127.0.0.1', () => {
      const { port: freePort } = probe.address();
      probe.close(() => resolvePort(freePort));
    });
  });
}

/**
 * Rejects an E2E_BASE_URL that points at anything other than the server this
 * runner starts. Without this guard a stale E2E_BASE_URL silently redirects
 * the suite at an unrelated application.
 */
function assertBaseUrlTargetsStartedServer(candidate, port) {
  let parsed;
  try {
    parsed = new URL(candidate);
  } catch {
    throw new Error(`E2E_BASE_URL is not a valid URL: ${candidate}`);
  }

  if (!LOOPBACK_HOSTS.has(parsed.hostname)) {
    throw new Error(`E2E_BASE_URL must point at a loopback host, got: ${parsed.hostname}`);
  }
  if (parsed.port !== String(port)) {
    throw new Error(
      `E2E_BASE_URL port ${parsed.port || '(none)'} does not match the disposable server port ${port}. `
      + 'Unset E2E_BASE_URL to let the runner use the server it starts.',
    );
  }
  if (parsed.pathname !== '/' && parsed.pathname !== '') {
    throw new Error(`E2E_BASE_URL must not include a path, got: ${parsed.pathname}`);
  }
}

const uuid = randomUUID();
const database = join(tmpdir(), `servicehub-e2e-${uuid}.sqlite`);
const storageRoot = `storage/qa-e2e-${uuid}`;
/**
 * The runner touches this file for as long as it is alive. serve.mjs watches
 * it and shuts its PHP server down once it goes stale, so a runner that is
 * killed outright (SIGKILL, `taskkill /F`) can never leave an orphaned QA
 * server behind holding the disposable SQLite file open.
 */
const heartbeatFile = join(tmpdir(), `servicehub-e2e-${uuid}.heartbeat`);
/**
 * Every run owns its artifact directories.
 *
 * Two runners started at the same time (for example from another terminal)
 * would otherwise write into the same `test-results/` and
 * `playwright-report/` folders and clobber each other's traces, which turns
 * a real pass into a spurious `browserContext.close: ENOENT` failure.
 */
const runOutputDir = join(resolve(projectRoot, 'test-results'), `run-${uuid}`);
const runReportDir = join(resolve(projectRoot, 'playwright-report'), `run-${uuid}`);
const playwrightArgs = process.argv.slice(2);
const hasOutputFlag = playwrightArgs.some(
  (argument) => argument === '--output' || argument.startsWith('--output='),
);
const ownsRunOutputDir = !hasOutputFlag;
const ownsRunReportDir = !process.env.PLAYWRIGHT_HTML_OUTPUT_DIR;
/**
 * Keeps the Playwright artifacts of this run on disk.
 *
 * A failed run is only diagnosable with the trace and the page snapshot that
 * Playwright writes next to the failure, so the artifacts can be kept for one
 * run while the disposable database and storage are still removed.
 */
const keepArtifacts = process.env.E2E_KEEP_ARTIFACTS === '1';

/**
 * The exit code of the Playwright run, once it is known.
 *
 * A failing run keeps its trace, screenshot and HTML report so the failure can
 * be diagnosed afterwards; only a successful run removes them.
 */
let playwrightExitCode = null;

const port = process.env.E2E_SERVER_PORT ?? String(await getFreePort());
const baseUrl = `http://127.0.0.1:${port}`;
const runToken = randomUUID();
const lifecycleTrackingCode = requireQaLifecycleTrackingCode(
  process.env.E2E_QA_TRACKING_CODE ?? DEFAULT_QA_LIFECYCLE_TRACKING_CODE,
);

await assertPortAvailable(port);

if (process.env.E2E_BASE_URL) {
  assertBaseUrlTargetsStartedServer(process.env.E2E_BASE_URL, port);
}

const environment = {
  ...process.env,
  APP_ENV: 'qa',
  APP_URL: baseUrl,
  E2E_SERVER_PORT: port,
  E2E_BASE_URL: baseUrl,
  E2E_RUN_TOKEN: runToken,
  E2E_QA_TRACKING_CODE: lifecycleTrackingCode,
  APP_KEY: process.env.APP_KEY || readEnvValue(envPath, 'APP_KEY'),
  QA_DEMO_PASSWORD: process.env.QA_DEMO_PASSWORD || readEnvValue(envPath, 'QA_DEMO_PASSWORD'),
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: database,
  // The disposable runtime owns its cache. `CACHE_STORE=database` keeps the
  // cache inside the disposable SQLite file, so a rate-limit counter can never
  // leak between the local app and the E2E run. The prefix adds the second
  // half of the contract: it is the key namespace the server and the QA
  // database helper must agree on.
  CACHE_STORE: 'database',
  CACHE_PREFIX: `servicehub-e2e-${uuid}`,
  QA_STORAGE_ROOT: storageRoot,
  E2E_HEARTBEAT_FILE: heartbeatFile,
  E2E_CLEANUP_DATABASE: '1',
  E2E_CLEANUP_STORAGE: '1',
  // The Playwright teardown is the safety net for a runner that dies before
  // its own cleanup runs. It only ever touches these exact namespaces.
  E2E_DATABASE_FOR_CLEANUP: database,
  E2E_STORAGE_FOR_CLEANUP: storageRoot,
  PLAYWRIGHT_HTML_OUTPUT_DIR: process.env.PLAYWRIGHT_HTML_OUTPUT_DIR ?? runReportDir,
};

if (!environment.APP_KEY) {
  throw new Error('APP_KEY is required (set it in .env or the environment).');
}
assertQaPassword(environment.QA_DEMO_PASSWORD);

/**
 * Terminates a child process tree and waits (bounded) for Windows to release
 * the file handles it held, so the disposable database can be deleted.
 */
function stopProcess(child) {
  if (!child || child.exitCode !== null || child.signalCode !== null) return;

  if (process.platform === 'win32') {
    spawnSync('taskkill', ['/pid', String(child.pid), '/T', '/F'], { stdio: 'ignore' });
  } else {
    try {
      child.kill('SIGTERM');
    } catch {
      // The process is already gone.
    }
  }

  // Windows releases the SQLite handle asynchronously after taskkill returns,
  // so give the filesystem a moment before the cleanup retries kick in.
  sleepSync(CLEANUP_RETRY_BASE_MS);
}

/**
 * Waits until a child process has actually exited.
 *
 * The wait is bounded so a stuck server can never block the teardown.
 */
function waitForProcessExit(child, timeoutMs) {
  if (!child) return Promise.resolve(true);
  if (child.exitCode !== null || child.signalCode !== null) return Promise.resolve(true);

  return new Promise((resolveExit) => {
    const timer = setTimeout(() => resolveExit(false), timeoutMs);
    timer.unref();
    child.once('exit', () => {
      clearTimeout(timer);
      resolveExit(true);
    });
  });
}

/**
 * Waits until a forwarded output stream has ended, so the last chunk of the
 * report is not lost when the streams are released.
 */
function waitForStreamEnd(stream, timeoutMs) {
  if (!stream || stream.destroyed || stream.readableEnded) return Promise.resolve(true);

  return new Promise((resolveEnd) => {
    const timer = setTimeout(() => resolveEnd(false), timeoutMs);
    timer.unref();
    const finish = () => {
      clearTimeout(timer);
      resolveEnd(true);
    };
    stream.once('end', finish);
    stream.once('close', finish);
  });
}

/**
 * Releases the runner's forwarding pipes to a child.
 *
 * The server and Playwright run with their own pipes instead of inheriting the
 * runner's stdout. A grandchild that survives the teardown - for example the
 * PHP process behind `php artisan serve`, which `taskkill /T` does not
 * always reach because Laravel starts it through a shell - would otherwise keep
 * the harness's stdout handle open, and the harness would wait for the end of
 * the output long after the run had already finished.
 */
function releaseChildStreams(child) {
  if (!child) return;

  for (const stream of [child.stdin, child.stdout, child.stderr]) {
    if (stream && typeof stream.destroy === 'function') {
      stream.destroy();
    }
  }
}

/**
 * Forwards a child's output to the runner's own output.
 */
function forwardChildOutput(child) {
  // A stream that fails (a closed pipe, for example when the caller stops
  // reading the report) emits an 'error' event. Without a listener that event
  // terminates the process, so a broken report pipe could kill the runner
  // without a single line of diagnostics.
  const forward = (source, destination, label) => {
    if (!source || !destination) return;
    source.on('error', (error) => {
      console.error(`[run-disposable] The ${label} output stream failed: ${error.message}`);
    });
    destination.on('error', (error) => {
      console.error(`[run-disposable] The runner output stream failed: ${error.message}`);
    });
    source.pipe(destination, { end: false });
  };

  forward(child.stdout, process.stdout, 'server');
  forward(child.stderr, process.stderr, 'server');
}

/**
 * Removes the runner's heartbeat file.
 *
 * serve.mjs treats a missing heartbeat as "the runner is gone" and shuts the
 * QA server down, so removing the file starts the orderly teardown.
 */
function removeHeartbeatFile() {
  try {
    rmSync(heartbeatFile, { force: true });
  } catch {
    // A locked heartbeat file must not stop the teardown.
  }
}

/**
 * Removes every artifact owned by this run. Each removal is attempted even
 * when an earlier path is still locked by Windows.
 */
function cleanupOwnedArtifacts() {
  const artifacts = [
    { path: database, options: { force: true } },
    ...sqliteSidecarPaths(database).map((path) => ({ path, options: { force: true } })),
    { path: resolve(projectRoot, storageRoot), options: { recursive: true, force: true } },
    { path: heartbeatFile, options: { force: true } },
  ];

  // A failing run keeps its trace, screenshot and HTML report: without them
  // the failure is not diagnosable. Only a successful run removes them.
  const runFailed = playwrightExitCode !== null && playwrightExitCode !== 0;
  const keepRunArtifacts = keepArtifacts || runFailed;

  if (ownsRunOutputDir && !keepRunArtifacts) {
    artifacts.push({ path: runOutputDir, options: { recursive: true, force: true } });
  }
  if (ownsRunReportDir && !keepRunArtifacts) {
    artifacts.push({ path: runReportDir, options: { recursive: true, force: true } });
  }

  removeArtifacts(artifacts);

  if (keepRunArtifacts) {
    console.log(`[run-disposable] Kept Playwright artifacts: ${runOutputDir}`);
    console.log(`[run-disposable] Kept HTML report: ${runReportDir}`);
  }
}

/**
 * Publishes a liveness signal that serve.mjs watches.
 *
 * The timer is unref'd so it never keeps the runner alive on its own, and it
 * is cleared as soon as the run is over.
 */
function startHeartbeat() {
  writeFileSync(heartbeatFile, String(Date.now()));

  const timer = setInterval(() => {
    try {
      writeFileSync(heartbeatFile, String(Date.now()));
    } catch {
      // A failed update makes the heartbeat stale, which is exactly the
      // signal serve.mjs needs to tear the server down.
    }
  }, HEARTBEAT_INTERVAL_MS);
  timer.unref();

  return timer;
}

/** Resolves the Playwright CLI without going through a shell. */
function resolvePlaywrightCommand() {
  const localCli = resolve(projectRoot, 'node_modules/@playwright/test/cli.js');
  if (existsSync(localCli)) {
    return { command: process.execPath, args: [localCli] };
  }
  return { command: 'npx', args: ['playwright'], shell: process.platform === 'win32' };
}

let serverSpawnError = null;
let playwrightSpawnError = null;

function spawnServer() {
  const child = spawn(process.execPath, [resolve(projectRoot, 'e2e-tests/support/serve.mjs')], {
    cwd: projectRoot,
    env: environment,
    stdio: ['ignore', 'pipe', 'pipe'],
    // Detached on purpose. On Windows a child that shares the parent's console
    // is torn down together with it, so a force-killed runner would take the
    // server down before its watchdog could stop the PHP tree and remove the
    // disposable database and storage root. A detached child survives the
    // runner, notices the stale heartbeat and cleans up after itself.
    detached: true,
    windowsHide: true,
  });

  forwardChildOutput(child);

  child.on('error', (error) => {
    serverSpawnError = error;
    console.error('[run-disposable] The disposable QA server could not be started.');
    console.error(error);
  });

  return child;
}

function spawnPlaywright() {
  const { command, args, shell } = resolvePlaywrightCommand();
  const outputArgs = ownsRunOutputDir ? [`--output=${runOutputDir}`] : [];
  const timeoutArgs = [`--global-timeout=${PLAYWRIGHT_RUN_TIMEOUT_MS}`];
  const child = spawn(command, [...args, 'test', '--config=playwright.e2e.config.ts', ...outputArgs, ...timeoutArgs, ...playwrightArgs], {
    cwd: projectRoot,
    stdio: ['ignore', 'pipe', 'pipe'],
    shell: Boolean(shell),
    env: environment,
  });

  forwardChildOutput(child);

  child.on('error', (error) => {
    playwrightSpawnError = error;
    console.error('[run-disposable] Playwright could not be started.');
    console.error(error);
  });

  return child;
}

/**
 * Waits for the Playwright CLI to exit, with an upper bound.
 *
 * A hung worker, a hung reporter or a browser that never dies must not keep
 * the runner alive forever with the disposable database and storage root still
 * on disk, so the wait expires and the child is stopped.
 */
function waitForExit(child, timeoutMs) {
  return new Promise((resolveExit) => {
    let settled = false;
    const finish = (code) => {
      if (settled) return;
      settled = true;
      clearTimeout(timer);
      resolveExit(code);
    };

    const timer = setTimeout(() => {
      console.error(
        `[run-disposable] Playwright did not finish within ${Math.round(timeoutMs / 1000)}s; stopping it.`,
      );
      finish(124);
    }, timeoutMs);
    timer.unref();

    child.once('error', () => finish(1));
    // 'exit' is used instead of 'close': the process can be gone while a
    // grandchild still holds the inherited stdout pipe, and waiting for
    // 'close' would hang the runner in that case.
    child.once('exit', (code) => finish(code ?? 1));
  });
}

async function probeServer() {
  return probeQaRuntime(baseUrl, runToken, READY_PROBE_TIMEOUT_MS);
}

async function waitForReady(server) {
  const deadline = Date.now() + READY_TIMEOUT_MS;
  while (Date.now() < deadline) {
    if (serverSpawnError || server.exitCode !== null || server.signalCode !== null) {
      console.error(
        `[run-disposable] The disposable QA server stopped before it became ready `
        + `(exitCode=${server.exitCode}, signal=${server.signalCode}).`,
      );
      return false;
    }
    if (await probeServer()) {
      return true;
    }
    await new Promise((resolveTimeout) => setTimeout(resolveTimeout, READY_PROBE_INTERVAL_MS));
  }
  return false;
}

let server = null;
let playwright = null;
let heartbeat = null;
let interrupted = false;

/**
 * Tears the disposable runtime down and exits. Registered before the run
 * starts so an interrupt during a long test still removes the temporary
 * database and storage root.
 */
function handleSignal() {
  if (interrupted) return;
  interrupted = true;

  // The interrupt path uses the same ordered teardown as a normal finish:
  // the server has to release the SQLite file before the artifacts can be
  // removed.
  cleanupOnce().finally(() => process.exit(1));
}

let cleanupPromise = null;

/**
 * Runs the teardown exactly once.
 *
 * The teardown has to run after a normal finish, after a failed run and after
 * an uncaught exception inside the runner. Running it twice would race with
 * itself over the disposable database, so the promise is shared.
 */
function cleanupOnce() {
  if (cleanupPromise) return cleanupPromise;

  cleanupPromise = (async () => {
    // Stop the test runner first, then the server, and only then remove the
    // disposable artifacts: deleting while the server still holds the SQLite
    // file fails on Windows.
    stopProcess(playwright);
    await waitForProcessExit(playwright, PROCESS_EXIT_TIMEOUT_MS);

    // Stop the heartbeat first. serve.mjs watches it and stops its PHP server
    // (and removes its database and storage) once the heartbeat goes stale or
    // disappears, so the runner waits for that orderly shutdown before it
    // deletes anything itself.
    if (heartbeat) {
      clearInterval(heartbeat);
      heartbeat = null;
    }
    removeHeartbeatFile();
    await waitForProcessExit(server, SERVER_SHUTDOWN_TIMEOUT_MS);

    // Only force-kill a server that did not shut itself down.
    stopProcess(server);
    await waitForProcessExit(server, PROCESS_EXIT_TIMEOUT_MS);

    // Let the forwarded report drain before the pipes are released.
    await waitForStreamEnd(playwright?.stdout, PROCESS_EXIT_TIMEOUT_MS);
    releaseChildStreams(playwright);
    releaseChildStreams(server);

    try {
      cleanupOwnedArtifacts();
    } catch (error) {
      console.error('[run-disposable] Could not remove the disposable QA artifacts.');
      console.error(error);
      process.exitCode = 1;
    }

    if (server && server.exitCode !== null) {
      console.log(`[run-disposable] Disposable QA server exit code: ${server.exitCode}`);
    }
  })();

  return cleanupPromise;
}

/**
 * A crash inside the runner must still leave no disposable runtime behind.
 *
 * Without this handler an uncaught exception in an asynchronous callback skips
 * the surrounding try/finally, so the temporary database, storage root and
 * child processes would survive the crash.
 */
process.on('uncaughtException', (error) => {
  console.error('[run-disposable] The runner hit an uncaught exception.');
  console.error(error instanceof Error ? error.stack : error);
  process.exitCode = 1;
  cleanupOnce().finally(() => process.exit(1));
});

process.on('unhandledRejection', (reason) => {
  console.error('[run-disposable] The runner hit an unhandled rejection.');
  console.error(reason instanceof Error ? reason.stack : reason);
  process.exitCode = 1;
});

for (const signal of ['SIGINT', 'SIGTERM', 'SIGHUP', 'SIGBREAK']) {
  process.on(signal, handleSignal);
}

try {
  heartbeat = startHeartbeat();
  server = spawnServer();
  console.log(`[run-disposable] QA runtime port: ${port}`);

  // serve.mjs runs migrate + qa:seed before binding artisan serve, so allow a
  // generous window before declaring the runtime unbootable.
  if (!await waitForReady(server)) {
    if (serverSpawnError) {
      throw serverSpawnError;
    }

    throw new Error(`Disposable QA server did not become ready within ${READY_TIMEOUT_MS / 1000}s.`);
  }

  console.log(`[run-disposable] Playwright artifacts: ${runOutputDir}`);
  console.log(`[run-disposable] HTML report: ${runReportDir}`);
  playwright = spawnPlaywright();
  const exitCode = await waitForExit(playwright, PLAYWRIGHT_RUN_TIMEOUT_MS + PLAYWRIGHT_EXIT_GRACE_MS);
  playwrightExitCode = exitCode;
  process.exitCode = exitCode;
} catch (error) {
  console.error(error instanceof Error ? error.message : error);
  process.exitCode = 1;
} finally {
  await cleanupOnce();
}

// Drop the interrupt handlers again so the runner can exit on its own once
// the run and the cleanup are done.
for (const signal of ['SIGINT', 'SIGTERM', 'SIGHUP', 'SIGBREAK']) {
  process.off(signal, handleSignal);
}
