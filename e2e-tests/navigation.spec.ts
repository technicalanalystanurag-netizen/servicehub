import { expect, test } from './fixtures';

test('home page shows QA mode and local-only support information @smoke', async ({ page }) => {
  await page.goto('/');

  await expect(page.getByRole('heading', { level: 1 }).first()).toBeVisible();
  await expect(page.getByText('QA TEST MODE')).toBeVisible();

  const supportLink = page.getByRole('link', { name: 'Open QA support information' });
  const href = await supportLink.getAttribute('href');
  expect(href).not.toBeNull();
  const supportUrl = new URL(href!, page.url());
  expect(supportUrl.origin).toBe(new URL(page.url()).origin);
  expect(supportUrl.pathname).toBe('/contact');
  await expect(page.locator('a[href^="https://wa.me"], a[href^="tel:"]')).toHaveCount(0);

  await supportLink.click();
  await expect(page).toHaveURL(/\/contact$/);
  await expect(page.getByRole('heading', { name: 'Contact channels are disabled in QA' })).toBeVisible();
  await expect(page.getByRole('link', { name: /WhatsApp|Call Desk/ })).toHaveCount(0);
});

test('catalog anchor sections exist and scroll into view', async ({ page, catalogPage }) => {
  await catalogPage.goto();

  await expect(catalogPage.catalog).toBeVisible();

  await page.goto('/services#howItWorksSection');
  await expect(catalogPage.howItWorks).toBeVisible();

  await page.goto('/services#servicesCatalog');
  await expect(catalogPage.catalog).toBeInViewport();
});

test('footer policy links resolve to real pages', async ({ page }) => {
  await page.goto('/');

  const footer = page.locator('footer');
  for (const path of ['/privacy', '/terms', '/refund-cancellation-policy', '/data-deletion', '/contact']) {
    await expect(footer.locator(`a[href$="${path}"]`).first()).toBeVisible();
  }

  const response = await page.goto('/privacy');
  expect(response?.status()).toBe(200);
  await expect(page.getByRole('heading', { level: 1 }).first()).toBeVisible();
});
