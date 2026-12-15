import { defineConfig, devices } from '@playwright/test';
import { randomBytes, randomUUID } from 'node:crypto';
import { existsSync, readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { isAbsolute, join, resolve } from 'node:path';

import {
  DEFAULT_QA_LIFECYCLE_TRACKING_CODE,
  requireQaLifecycleTrackingCode,
} from './e2e-tests/support/fixture-pin.mjs';

const isCI = !!process.env.CI;
const serverPort = process.env.E2E_SERVER_PORT ?? '8021';
const baseURL = process.env.E2E_BASE_URL ?? `http://127.0.0.1:${serverPort}`;
const parsedBaseURL = new URL(baseURL);
if (!['127.0.0.1', 'localhost', '::1'].includes(parsedBaseURL.hostname)) {
  throw new Error('E2E_BASE_URL must point to a local QA server.');
}

const configuredDatabase = process.env.E2E_DB_DATABASE;
const persistentDatabase = resolve('storage/qa/servicehub-qa.sqlite');
const e2eDatabase = configuredDatabase
  ? (isAbsolute(configuredDatabase) ? resolve(configuredDatabase) : resolve(configuredDatabase))
  : join(tmpdir(), `servicehub-e2e-${randomUUID()}.sqlite`);

if (configuredDatabase && e2eDatabase !== persistentDatabase) {
  throw new Error('E2E_DB_DATABASE may only select the isolated storage/qa database.');
}

const cleanupE2eDatabase = !configuredDatabase;
const qaStorageRoot = cleanupE2eDatabase ? `storage/qa-e2e-${randomUUID()}` : 'storage/qa';
const appKeyPath = join(persistentDatabase, '..', 'app.key');
const demoPasswordPath = join(persistentDatabase, '..', 'demo-password.txt');
const appKey = cleanupE2eDatabase
  ? `base64:${randomBytes(32).toString('base64')}`
  : existsSync(appKeyPath) ? readFileSync(appKeyPath, 'utf8').trim() : '';
const demoPassword = process.env.QA_DEMO_PASSWORD
  ?? (cleanupE2eDatabase ? randomBytes(24).toString('base64url') : existsSync(demoPasswordPath) ? readFileSync(demoPasswordPath, 'utf8').trim() : '');
const runToken = randomUUID();
const cachePrefix = 'digital-cafe-qa-e2e-';
const lifecycleTrackingCode = requireQaLifecycleTrackingCode(
  process.env.E2E_QA_TRACKING_CODE ?? DEFAULT_QA_LIFECYCLE_TRACKING_CODE,
);

if (!appKey || demoPassword.length < 12) {
  throw new Error('Persistent QA runs require storage/qa/app.key and demo-password.txt from qa/setup.ps1.');
}

process.env.APP_ENV = 'qa';
process.env.APP_KEY = appKey;
process.env.E2E_BASE_URL = baseURL;
process.env.E2E_RUN_TOKEN = runToken;
process.env.E2E_QA_TRACKING_CODE = lifecycleTrackingCode;
process.env.APP_DEBUG = 'false';
process.env.APP_URL = baseURL;
process.env.DB_CONNECTION = 'sqlite';
process.env.DB_DATABASE = e2eDatabase;
process.env.DB_URL = '';
process.env.DATABASE_URL = '';
process.env.QA_STORAGE_ROOT = qaStorageRoot;
process.env.QA_DEMO_PASSWORD = demoPassword;
process.env.QA_DEMO_CUSTOMER_EMAIL = 'qa.customer01@example.test';
process.env.E2E_CLEANUP_DATABASE = cleanupE2eDatabase ? '1' : '0';
process.env.E2E_CLEANUP_STORAGE = cleanupE2eDatabase ? '1' : '0';
process.env.E2E_DATABASE_FOR_CLEANUP = e2eDatabase;
process.env.E2E_STORAGE_FOR_CLEANUP = qaStorageRoot;
// The QA database helper runs inside the Playwright process and has to use
// the same cache prefix as the server, otherwise it looks up the rate-limiter
// counters under a namespace the server never writes to.
process.env.CACHE_STORE = 'database';
process.env.CACHE_PREFIX = cachePrefix;

const isolatedEnvironment = {
  ...process.env,
  APP_ENV: 'qa',
  APP_KEY: appKey,
  APP_DEBUG: 'false',
  APP_URL: baseURL,
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: e2eDatabase,
  DB_URL: '',
  DATABASE_URL: '',
  DB_USERNAME: '',
  DB_PASSWORD: '',
  QA_STORAGE_ROOT: qaStorageRoot,
  QA_DEMO_PASSWORD: demoPassword,
  E2E_RUN_TOKEN: runToken,
  E2E_QA_TRACKING_CODE: lifecycleTrackingCode,
  E2E_CLEANUP_DATABASE: process.env.E2E_CLEANUP_DATABASE,
  E2E_CLEANUP_STORAGE: process.env.E2E_CLEANUP_STORAGE,
  E2E_DATABASE_FOR_CLEANUP: e2eDatabase,
  E2E_STORAGE_FOR_CLEANUP: qaStorageRoot,
  CACHE_STORE: 'database',
  CACHE_PREFIX: cachePrefix,
  SESSION_DRIVER: 'database',
  SESSION_COOKIE: 'digital-cafe-qa-e2e-session',
  QUEUE_CONNECTION: 'database',
  QUEUE_FAILED_DRIVER: 'database-uuids',
  FILESYSTEM_DISK: 'local',
  MAIL_MAILER: 'array',
  MAIL_HOST: '',
  MAIL_USERNAME: '',
  MAIL_PASSWORD: '',
  MAIL_FROM_ADDRESS: 'qa@example.test',
  MAILTRAP_USERNAME: '',
  MAILTRAP_PASSWORD: '',
  MAILTRAP_FROM_ADDRESS: '',
  ADMIN_NOTIFICATION_EMAIL: 'qa.admin@example.test',
  BOOKING_NOTIFICATION_EMAIL: 'qa.admin@example.test',
  ADMIN_EMAIL_NOTIFICATIONS_ENABLED: 'false',
  ADMIN_WHATSAPP_NOTIFICATIONS_ENABLED: 'false',
  WHATSAPP_ACCESS_TOKEN: '',
  WHATSAPP_PHONE_NUMBER_ID: '',
  WHATSAPP_BUSINESS_ACCOUNT_ID: '',
  WHATSAPP_ADMIN_NUMBER: '',
  WHATSAPP_NOTIFICATION_TEMPLATE: '',
  CASHFREE_CLIENT_ID: '',
  CASHFREE_CLIENT_SECRET: '',
  CASHFREE_ENVIRONMENT: 'sandbox',
  AWS_ACCESS_KEY_ID: '',
  AWS_SECRET_ACCESS_KEY: '',
  AWS_BUCKET: '',
  LOG_CHANNEL: 'single',
  LOG_LEVEL: 'warning',
};

export default defineConfig({
  testDir: './e2e-tests',
  testMatch: '**/*.spec.ts',
  globalSetup: './e2e-tests/support/global-setup.ts',
  globalTeardown: './e2e-tests/support/global-teardown.ts',
  fullyParallel: true,
  timeout: 90_000,
  expect: { timeout: 10_000 },
  forbidOnly: isCI,
  retries: isCI ? 2 : 0,
  workers: 1,
  reporter: isCI ? [['blob'], ['github']] : [['html', { open: 'never' }]],
  use: {
    baseURL,
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
  webServer: {
    command: 'node e2e-tests/support/serve.mjs',
    url: baseURL,
    reuseExistingServer: false,
    timeout: 180_000,
    env: isolatedEnvironment,
  },
});
