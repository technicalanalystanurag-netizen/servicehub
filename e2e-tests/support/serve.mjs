import { spawn, spawnSync } from 'node:child_process';
import { closeSync, existsSync, mkdirSync, openSync, rmSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, dirname, isAbsolute, join, resolve, sep } from 'node:path';

import { removeArtifacts, sqliteSidecarPaths } from './disposable-runtime.mjs';

const database = process.env.DB_DATABASE
  ? (isAbsolute(process.env.DB_DATABASE) ? resolve(process.env.DB_DATABASE) : resolve(process.env.DB_DATABASE))
  : '';
const cleanupDatabase = process.env.E2E_CLEANUP_DATABASE === '1';
const cleanupStorage = process.env.E2E_CLEANUP_STORAGE === '1';
const qaStorageRelative = (process.env.QA_STORAGE_ROOT ?? '').replaceAll('\\', '/');
const storageRoot = resolve(qaStorageRelative);
const expectedPersistentDatabase = resolve('storage/qa/servicehub-qa.sqlite');
const expectedPersistentStorage = resolve('storage/qa');
const temporaryDatabasePrefix = `${resolve(tmpdir())}${sep}servicehub-e2e-`;
const storageBase = `${resolve('storage')}${sep}`;
const disposableStorageName = /^qa-e2e-[a-f0-9-]{36}$/i;
const HEARTBEAT_POLL_MS = 2_000;
const HEARTBEAT_STALE_MS = 10_000;
/** The runner's liveness file; see the heartbeat watchdog below. */
const heartbeatFile = process.env.E2E_HEARTBEAT_FILE ?? '';

if (process.env.APP_ENV !== 'qa' || process.env.DB_CONNECTION !== 'sqlite' || !database || !process.env.APP_KEY) {
  throw new Error('The E2E server requires an explicitly configured isolated QA runtime.');
}

if (!/^storage\/qa(?:-e2e-[a-f0-9-]{36})?$/i.test(qaStorageRelative) || !storageRoot.startsWith(storageBase)) {
  throw new Error('Refusing to use storage outside a dedicated QA directory.');
}

if (cleanupDatabase) {
  if (!database.startsWith(temporaryDatabasePrefix) || !/^servicehub-e2e-[a-f0-9-]{36}\.sqlite$/i.test(basename(database))) {
    throw new Error('Refusing to clean up an E2E database outside its temporary namespace.');
  }
  if (!cleanupStorage || !disposableStorageName.test(basename(storageRoot)) || existsSync(storageRoot)) {
    throw new Error('Refusing to reuse or clean up an existing E2E storage directory.');
  }
  if (existsSync(database)) {
    throw new Error(`Refusing to reuse an existing disposable E2E database: ${database}`);
  }
} else if (database !== expectedPersistentDatabase || storageRoot !== expectedPersistentStorage) {
  throw new Error('Persistent E2E runs may use only storage/qa/servicehub-qa.sqlite and storage/qa.');
}

mkdirSync(dirname(database), { recursive: true });
mkdirSync(storageRoot, { recursive: true });

// Laravel expects its runtime directories to exist when the QA app boots.
// Each E2E run gets a fresh storage root, so create required paths explicitly.
for (const relativePath of [
  'app/private',
  'app/public',
  'framework/cache/data',
  'framework/sessions',
  'framework/views',
  'logs',
]) {
  mkdirSync(join(storageRoot, relativePath), { recursive: true });
}

closeSync(openSync(database, 'a'));

const environment = {
  ...process.env,
  APP_ENV: 'qa',
  APP_DEBUG: 'false',
  APP_URL: process.env.APP_URL,
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: database,
  DB_URL: '',
  DATABASE_URL: '',
  QA_STORAGE_ROOT: qaStorageRelative,
  MAIL_MAILER: 'array',
  MAIL_HOST: '',
  MAIL_USERNAME: '',
  MAIL_PASSWORD: '',
  MAILTRAP_USERNAME: '',
  MAILTRAP_PASSWORD: '',
  ADMIN_NOTIFICATION_EMAIL: 'qa.admin@example.test',
  BOOKING_NOTIFICATION_EMAIL: 'qa.admin@example.test',
  ADMIN_EMAIL_NOTIFICATIONS_ENABLED: 'false',
  ADMIN_WHATSAPP_NOTIFICATIONS_ENABLED: 'false',
  WHATSAPP_ACCESS_TOKEN: '',
  WHATSAPP_PHONE_NUMBER_ID: '',
  WHATSAPP_BUSINESS_ACCOUNT_ID: '',
  WHATSAPP_ADMIN_NUMBER: '',
  CASHFREE_CLIENT_ID: '',
  CASHFREE_CLIENT_SECRET: '',
  CASHFREE_ENVIRONMENT: 'sandbox',
  AWS_ACCESS_KEY_ID: '',
  AWS_SECRET_ACCESS_KEY: '',
  AWS_BUCKET: '',
  QUEUE_CONNECTION: 'database',
  SESSION_DRIVER: 'database',
  CACHE_STORE: 'database',
  // The runner owns the cache prefix so the disposable runtime never shares
  // cache keys with the developer's own local application.
  CACHE_PREFIX: process.env.CACHE_PREFIX ?? 'servicehub-e2e',
  // The disposable runtime is self-contained: it never depends on a running
  // Meilisearch instance, so the desk search always resolves against the
  // temporary SQLite database instead of an external index.
  SCOUT_DRIVER: 'collection',
  // Laravel's own log output is routed to stderr so the harness captures
  // server-side warnings and errors (a Blade view that fails to render, a
  // failed notification, a database error) next to the HTTP access log
  // instead of hiding them in the disposable storage root that is deleted
  // at the end of the run.
  LOG_CHANNEL: 'stderr',
  LOG_LEVEL: process.env.LOG_LEVEL ?? 'info',
};

/**
 * Removes every disposable artifact independently.
 *
 * A locked SQLite database must not prevent the disposable storage root from
 * being removed. The runner performs the same all-target cleanup after it
 * stops the server and is the authoritative final retry.
 */
function cleanup() {
  const artifacts = [];

  if (cleanupDatabase && database.startsWith(temporaryDatabasePrefix)) {
    artifacts.push({ path: database, options: { force: true } });
    // A rollback journal or a WAL file belongs to the disposable database and
    // has to disappear with it; a surviving `-wal` file can retain data.
    for (const sidecar of sqliteSidecarPaths(database)) {
      artifacts.push({ path: sidecar, options: { force: true } });
    }
  }
  if (cleanupStorage && disposableStorageName.test(basename(storageRoot)) && storageRoot.startsWith(storageBase)) {
    artifacts.push({ path: storageRoot, options: { recursive: true, force: true } });
  }

  try {
    removeArtifacts(artifacts);
  } catch (error) {
    // The runner owns the authoritative cleanup and retries on Windows locks,
    // so a failure here must never crash the server wrapper.
    console.error('[serve] Could not remove every disposable QA artifact; the runner will retry.');
    console.error(error);
  }
}

/**
 * Runs a PHP command and resolves when it succeeds.
 *
 * The command is spawned asynchronously on purpose: a synchronous call would
 * block the event loop, and with it the heartbeat watchdog, for the whole
 * migrate/seed phase - exactly the window in which a force-killed runner
 * would otherwise leave an orphaned server behind.
 */
function runPhp(args) {
  return new Promise((resolvePromise, rejectPromise) => {
    const child = spawn('php', args, { env: environment, stdio: 'inherit' });
    activePhp = child;

    child.on('error', (error) => {
      activePhp = null;
      cleanup();
      rejectPromise(error);
    });

    child.on('exit', (code) => {
      activePhp = null;
      // A shutdown that intentionally killed this command is not a boot
      // failure, so it must not be reported as one.
      if (code === 0 || stopping) {
        resolvePromise();
        return;
      }
      cleanup();
      const failure = new Error(`php ${args.join(' ')} exited with code ${code ?? 'unknown'}`);
      failure.exitCode = code ?? 1;
      rejectPromise(failure);
    });
  });
}

/** The PHP process that is currently running (migrate, seed or the server). */
let activePhp = null;
/** The long-running `php artisan serve` process, once the boot succeeded. */
let server = null;
let stopping = false;

startHeartbeatWatchdog();

let bootError = null;
try {
  await runPhp(['artisan', 'migrate', '--force']);
  await runPhp(['artisan', 'qa:seed']);
} catch (error) {
  bootError = error;
  console.error(error);
  process.exitCode = error?.exitCode ?? 1;
}

if (bootError === null && !stopping) {
  const port = process.env.E2E_SERVER_PORT ?? '8021';
  server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`], {
    env: environment,
    stdio: 'inherit',
  });
}

/**
 * Terminates a PHP process together with everything it spawned.
 *
 * On Windows a plain kill only reaches the direct child, so the whole tree is
 * taken down with taskkill.
 */
function stopPhpProcess(child, signal = 'SIGTERM') {
  if (!child || child.exitCode !== null || child.signalCode !== null) return;

  if (process.platform === 'win32') {
    const result = spawnSync('taskkill', ['/pid', String(child.pid), '/T', '/F'], { stdio: 'ignore' });
    if (result.status !== 0) {
      // A failed taskkill leaves the PHP process behind, so the watchdog
      // reports it instead of pretending the tree is gone.
      console.error(
        `[serve] taskkill could not stop the process tree ${child.pid} (exit code ${result.status ?? 'unknown'}).`,
      );
    }
    return;
  }

  try {
    child.kill(signal);
  } catch {
    // The process is already gone.
  }
}

/**
 * Stops the QA runtime and removes the disposable artifacts.
 *
 * Safe to call more than once: the first caller wins and every later call
 * returns immediately.
 */
function shutdown(reason) {
  if (stopping) return;
  stopping = true;
  console.error(`[serve] ${reason}`);

  // In the watchdog case the runner is already gone, so its heartbeat file
  // belongs to this process.
  try {
    rmSync(heartbeatFile, { force: true });
  } catch {
    // A locked heartbeat file must not stop the shutdown.
  }

  stopPhpProcess(activePhp);
  stopPhpProcess(server);
  cleanup();
}

if (server) {
  server.on('error', (error) => {
    cleanup();
    console.error(error);
    process.exitCode = 1;
  });

  server.on('exit', (code) => {
    cleanup();
    if (!stopping) {
      process.exitCode = code ?? 1;
    }
  });
}

// SIGHUP and SIGBREAK matter on Windows: terminating a console process makes
// the operating system notify the other processes attached to the same
// console, and an unhandled SIGHUP would kill this wrapper without running
// any cleanup at all.
for (const signal of ['SIGINT', 'SIGTERM', 'SIGHUP', 'SIGBREAK']) {
  process.on(signal, () => {
    shutdown(`Received ${signal}; stopping the disposable QA server.`);
  });
}

/**
 * Watches the runner's heartbeat and shuts the server down once it goes
 * stale. The runner removes the heartbeat file when it cleans up and stops
 * touching it when it dies, so either case ends with no orphaned QA server
 * holding the disposable SQLite file open.
 */
function startHeartbeatWatchdog() {
  if (!heartbeatFile) return;

  const timer = setInterval(() => {
    let staleFor = Number.POSITIVE_INFINITY;
    try {
      staleFor = Date.now() - statSync(heartbeatFile).mtimeMs;
    } catch {
      // The heartbeat file is gone. The runner writes it before it spawns
      // this wrapper, so a missing file means the runner is gone - even when
      // this process never saw the file itself.
    }

    if (staleFor < HEARTBEAT_STALE_MS) return;

    shutdown('The runner stopped updating its heartbeat; stopping the disposable QA server.');
  }, HEARTBEAT_POLL_MS);
  timer.unref();
}
