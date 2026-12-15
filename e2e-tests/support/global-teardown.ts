import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, dirname, resolve, sep } from 'node:path';

const CLEANUP_ATTEMPTS = 10;
const CLEANUP_RETRY_BASE_MS = 200;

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

  removeWithRetry(resolve(database), { force: true });
  removeWithRetry(storageRoot, { recursive: true, force: true });
}
