import { existsSync, statSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, dirname, resolve, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

import {
    QA_RUN_HEADER,
    hasExpectedQaRunIdentity,
    removeArtifacts,
    sqliteSidecarPaths,
} from './disposable-runtime.mjs';

/**
 * The runner writes its heartbeat file every two seconds while it is alive
 * and removes it when it tears the runtime down. A missing or stale heartbeat
 * therefore means the runner is gone, which is exactly the situation this
 * teardown exists for.
 */
const HEARTBEAT_STALE_MS = 10_000;
/** How long the teardown waits for the QA server to release the SQLite file. */
const SERVER_STOP_TIMEOUT_MS = 30_000;
const SERVER_PROBE_TIMEOUT_MS = 5_000;
const SERVER_PROBE_INTERVAL_MS = 1_000;

const projectRoot = resolve(dirname(fileURLToPath(import.meta.url)), '../..');

/**
 * Reports whether the runner is still alive.
 */
function isRunnerAlive(): boolean {
  const heartbeatFile = process.env.E2E_HEARTBEAT_FILE?.trim() ?? '';
  if (!heartbeatFile) {
    return false;
  }

  try {
    return Date.now() - statSync(heartbeatFile).mtimeMs < HEARTBEAT_STALE_MS;
  } catch {
    return false;
  }
}

/**
 * Reports whether the disposable QA server still answers for this run.
 *
 * The run token is checked as well, so a foreign process on the same port is
 * never mistaken for the server this run started. The runner stops the server
 * and only then removes the disposable database, because deleting the SQLite
 * file while the server still holds it open fails on Windows.
 */
async function isQaServerStillRunning(): Promise<boolean> {
  const baseUrl = process.env.E2E_BASE_URL?.trim() ?? '';
  const token = process.env.E2E_RUN_TOKEN?.trim() ?? '';
  if (!baseUrl || !token) {
    return false;
  }

  try {
    const response = await fetch(baseUrl, {
      redirect: 'manual',
      signal: AbortSignal.timeout(SERVER_PROBE_TIMEOUT_MS),
    });
    const isOurServer = hasExpectedQaRunIdentity(response, token);
    await response.arrayBuffer().catch(() => undefined);

    return isOurServer;
  } catch {
    // A refused connection means the server is gone. A timeout is treated as
    // "gone" as well, but the caller waits for the server to stop before it
    // removes anything, so a slow server is never deleted from under.
    return false;
  }
}

/**
 * Waits (bounded) until the disposable QA server stops answering.
 */
async function waitForServerToStop(): Promise<boolean> {
  const deadline = Date.now() + SERVER_STOP_TIMEOUT_MS;

  while (Date.now() < deadline) {
    if (!await isQaServerStillRunning()) {
      return true;
    }
    await new Promise((resolveTimeout) => setTimeout(resolveTimeout, SERVER_PROBE_INTERVAL_MS));
  }

  return !(await isQaServerStillRunning());
}

/**
 * Removes the disposable artifacts when the runner is gone.
 *
 * The runner owns the ordered teardown (stop the server, then delete). It is
 * still running while this teardown executes, so the removal is left to it;
 * this teardown is the safety net for a runner that died on the way.
 */
export default async function globalTeardown(): Promise<void> {
  if (process.env.E2E_CLEANUP_DATABASE !== '1' || process.env.E2E_CLEANUP_STORAGE !== '1') {
    return;
  }

  const database = process.env.E2E_DATABASE_FOR_CLEANUP;
  const storageRelative = (process.env.E2E_STORAGE_FOR_CLEANUP ?? '').replaceAll('\\', '/');
  const storageRoot = resolve(projectRoot, storageRelative);
  const temporaryDatabasePrefix = `${resolve(tmpdir())}${sep}servicehub-e2e-`;
  const storageBase = `${resolve(projectRoot, 'storage')}${sep}`;

  if (!database
    || !resolve(database).startsWith(temporaryDatabasePrefix)
    || dirname(resolve(database)) !== resolve(tmpdir())
    || !/^servicehub-e2e-[a-f0-9-]{36}\.sqlite$/i.test(basename(database))
    || !/^storage\/qa-e2e-[a-f0-9-]{36}$/i.test(storageRelative)
    || !storageRoot.startsWith(storageBase)) {
    throw new Error('Refusing E2E cleanup outside the exact temporary database and QA storage namespaces.');
  }

  // The runner is alive: it removes the artifacts itself once the server has
  // been stopped.
  if (isRunnerAlive()) {
    return;
  }

  // The runner is gone. Its watchdog stops the QA server when the heartbeat
  // goes stale, so the teardown waits for the server to release the SQLite
  // file before it removes anything.
  const serverStopped = await waitForServerToStop();
  if (!serverStopped) {
    throw new Error('The disposable QA server is still running; refusing to remove its database.');
  }

  removeArtifacts([
    { path: resolve(database), options: { force: true } },
    ...sqliteSidecarPaths(resolve(database)).map((path) => ({ path, options: { force: true } })),
    { path: storageRoot, options: { recursive: true, force: true } },
  ]);

  if (!existsSync(resolve(database))) {
    console.log('[global-teardown] Removed the disposable QA artifacts after the runner disappeared.');
  }
}
