import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, dirname, resolve, sep } from 'node:path';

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

  rmSync(resolve(database), { force: true });
  rmSync(storageRoot, { recursive: true, force: true });
}
