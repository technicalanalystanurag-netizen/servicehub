import { test as base } from '@playwright/test';
import { ApplyPage } from './pages/apply.page';
import { LoginPage } from './pages/login.page';
import { RegisterPage } from './pages/register.page';
import { ServiceCatalogPage } from './pages/service-catalog.page';
import { TrackPage } from './pages/track.page';

export const test = base.extend<{
  catalogPage: ServiceCatalogPage;
  applyPage: ApplyPage;
  trackPage: TrackPage;
  registerPage: RegisterPage;
  loginPage: LoginPage;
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
});

export { expect } from '@playwright/test';
