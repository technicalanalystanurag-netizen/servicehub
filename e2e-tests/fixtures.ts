import { test as base } from '@playwright/test';
import { resetQaRateLimiters } from './helpers/qa-database';
import { requiredQaPassword } from './helpers/test-data';
import { AdminQuotationPage } from './pages/admin-quotation.page';
import { ApplyPage } from './pages/apply.page';
import { LoginPage } from './pages/login.page';
import { OperatorTaskPage } from './pages/operator-task.page';
import { RegisterPage } from './pages/register.page';
import { ServiceCatalogPage } from './pages/service-catalog.page';
import { SettlementPage } from './pages/settlement.page';
import { TrackPage } from './pages/track.page';

/**
 * The whole suite runs against a seeded QA runtime whose accounts all share
 * one credential, so the suite refuses to load without it.
 *
 * A missing credential is a hard failure, never a skip: a silently skipped
 * suite would be indistinguishable from a green run, and `npx playwright
 * test` must only be usable when the credential exists.
 */
requiredQaPassword();

export const test = base.extend<{
  catalogPage: ServiceCatalogPage;
  applyPage: ApplyPage;
  trackPage: TrackPage;
  registerPage: RegisterPage;
  loginPage: LoginPage;
  adminQuotationPage: AdminQuotationPage;
  operatorTaskPage: OperatorTaskPage;
  settlementPage: SettlementPage;
  qaRateLimiterReset: void;
}>({
  catalogPage: async ({ page }, use) => {
    await use(new ServiceCatalogPage(page));
  },
  applyPage: async ({ page }, use) => {
    await use(new ApplyPage(page));
  },
  trackPage: async ({ page }, use) => {
    await use(new TrackPage(page));
  },
  registerPage: async ({ page }, use) => {
    await use(new RegisterPage(page));
  },
  loginPage: async ({ page }, use) => {
    await use(new LoginPage(page));
  },
  adminQuotationPage: async ({ page }, use) => {
    await use(new AdminQuotationPage(page));
  },
  operatorTaskPage: async ({ page }, use) => {
    await use(new OperatorTaskPage(page));
  },
  settlementPage: async ({ page }, use) => {
    await use(new SettlementPage(page));
  },

  // Production rate limits are keyed per user (and per IP for anonymous
  // endpoints), so a suite that runs several flows inside one minute trips
  // anti-abuse limits that are unrelated to the behaviour under test. Every
  // test therefore starts from an empty rate-limiter state in the disposable
  // QA runtime.
  //
  // This has to be an auto fixture, not a `test.beforeEach` hook: a
  // top-level hook in this shared module is registered against the first
  // spec file that imports it, because Node caches the module and the later
  // files never re-register the hook. Those files would then run with the
  // rate-limit counters left over from the previous file and fail with a
  // misleading HTTP 429. An auto fixture belongs to the shared `test`
  // object, so it runs for every test in every spec file.
  qaRateLimiterReset: [async ({}, use) => {
    resetQaRateLimiters();
    await use();
  }, { auto: true }],
});

export { expect } from '@playwright/test';
