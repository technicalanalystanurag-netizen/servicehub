import { spawn, spawnSync } from 'node:child_process';
import { closeSync, existsSync, mkdirSync, openSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { basename, dirname, isAbsolute, join, resolve, sep } from 'node:path';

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
};

function cleanup() {
  if (cleanupDatabase && database.startsWith(temporaryDatabasePrefix)) {
    rmSync(database, { force: true });
  }
  if (cleanupStorage && disposableStorageName.test(basename(storageRoot)) && storageRoot.startsWith(storageBase)) {
    rmSync(storageRoot, { recursive: true, force: true });
  }
}

function runPhp(args) {
  const result = spawnSync('php', args, { env: environment, stdio: 'inherit' });
  if (result.error) {
    cleanup();
    throw result.error;
  }
  if (result.status !== 0) {
    cleanup();
    process.exit(result.status ?? 1);
  }
}

runPhp(['artisan', 'migrate', '--force']);
runPhp(['artisan', 'qa:seed']);

const port = process.env.E2E_SERVER_PORT ?? '8021';
const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`], {
  env: environment,
  stdio: 'inherit',
});

let stopping = false;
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

for (const signal of ['SIGINT', 'SIGTERM']) {
  process.on(signal, () => {
    stopping = true;
    if (server.exitCode !== null || server.signalCode !== null) {
      cleanup();
      return;
    }
    server.kill(signal);
  });
}
