import { expect, test } from './fixtures';
import { SEEDED_CUSTOMER, uniqueEmail } from './helpers/test-data';

test('a new user can register and is sent to email verification', async ({ page, registerPage }) => {
  await registerPage.register({
    name: 'E2E New User',
    email: uniqueEmail('register'),
    password: 'E2E-Password-123!',
  });

  await expect(page).toHaveURL(/\/verify-email/);
  await expect(page.getByRole('heading').first()).toBeVisible();
});

test('a seeded customer can log in to the dashboard', async ({ page, loginPage }) => {
  await loginPage.login(SEEDED_CUSTOMER.email, SEEDED_CUSTOMER.password);

  await expect(page).toHaveURL(/\/dashboard/);
  await expect(page.getByRole('heading', { level: 1 }).first()).toBeVisible();
});

test('login rejects a wrong password', async ({ page, loginPage }) => {
  await loginPage.goto();
  await page.locator('[name="email"]').fill(SEEDED_CUSTOMER.email);
  await page.locator('[name="password"]').fill('definitely-wrong');
  await page.getByRole('button', { name: 'Log in' }).click();

  await expect(page).toHaveURL(/\/login/);
  await expect(page.getByText(/credentials|password|email/i).first()).toBeVisible();
});
