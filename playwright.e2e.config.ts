import { defineConfig, devices } from '@playwright/test';

const isCI = !!process.env.CI;
const serverPort = process.env.E2E_SERVER_PORT ?? '8021';
const baseURL = process.env.E2E_BASE_URL ?? `http://127.0.0.1:${serverPort}`;
const parsedBaseURL = new URL(baseURL);
if (!['127.0.0.1', 'localhost', '::1'].includes(parsedBaseURL.hostname)) {
  throw new Error('E2E_BASE_URL must point to a local QA server.');
}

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
  reporter: isCI ? [['blob'], ['github']] : [['html', { open: 'never'}]],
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
});
