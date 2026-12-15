import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, dirname, resolve, sep } from 'node:path';

const CLEANUP_ATTEMPTS = 10;
const CLEANUP_RETRY_BASE_MS = 200;
const SERVER_PROBE_TIMEOUT_MS = 5_000;

/**
 * Synchronous sleep, used only in the bounded cleanup retry loop.
 */
function sleepSync(ms: number): void {
  Atomics.wait(new Int32Array(new SharedArrayBuffer(4)), 0, 0, ms);
}

/**
 * Removes a path, retrying on transient Windows sharing violations
 * (EPERM / EBUSY / ENOTEMPTY) caused by a just-stopped server.
 */
function removeWithRetry(path: string, options: { force: boolean; recursive?: boolean }): void {
  let lastError: unknown;
  for (let attempt = 1; attempt <= CLEANUP_ATTEMPTS; attempt += 1) {
    try {
      rmSync(path, options);
      return;
    } catch (error) {
      lastError = error;
      if (attempt < CLEANUP_ATTEMPTS) {
        sleepSync(Math.min(1_000, CLEANUP_RETRY_BASE_MS * attempt));
      }
    }
  }
  throw lastError;
}

/**
 * Reports whether the disposable QA server still answers.
 *
 * The runner stops the server and only then removes the disposable database,
 * because deleting the SQLite file while the server still holds it open fails
 * on Windows. The teardown therefore has to wait for the runner instead of
 * racing it.
 */
async function isQaServerStillRunning(): Promise<boolean> {
  const baseUrl = process.env.E2E_BASE_URL?.trim() ?? '';
  if (!baseUrl) return false;

  try {
    const response = await fetch(baseUrl, {
      redirect: 'manual',
      signal: AbortSignal.timeout(SERVER_PROBE_TIMEOUT_MS),
    });
    await response.arrayBuffer().catch(() => undefined);
    return true;
  } catch {
    return false;
  }
}

export default async function globalTeardown(): Promise<void> {
  if (process.env.E2E_CLEANUP_DATABASE !== '1' || process.env.E2E_CLEANUP_STORAGE !== '1') {
    return;
  }

  const database = process.env.E2E_DATABASE_FOR_CLEANUP;
  const storageRelative = (process.env.E2E_STORAGE_FOR_CLEANUP ?? '').replaceAll('\\', '/');
  const storageRoot = resolve(storageRelative);
  const temporaryDatabasePrefix = `${resolve(tmpdir())}${sep}servicehub-e2e-`;
  const storageBase = `${resolve('storage')}${sep}`;

  if (!database
    || !resolve(database).startsWith(temporaryDatabasePrefix)
    || dirname(resolve(database)) !== resolve(tmpdir())
    || !/^servicehub-e2e-[a-f0-9-]{36}\.sqlite$/i.test(basename(database))
    || !/^storage\/qa-e2e-[a-f0-9-]{36}$/i.test(storageRelative)
    || !storageRoot.startsWith(storageBase)) {
    throw new Error('Refusing E2E cleanup outside the exact temporary database and QA storage namespaces.');
  }

  // The runner owns the ordered teardown (stop the server, then delete). It
  // is still running while this teardown executes, so the removal is left to
  // it; the teardown is the safety net for a runner that died on the way.
  if (await isQaServerStillRunning()) {
    return;
  }

  removeWithRetry(resolve(database), { force: true });
  removeWithRetry(storageRoot, { recursive: true, force: true });
}
