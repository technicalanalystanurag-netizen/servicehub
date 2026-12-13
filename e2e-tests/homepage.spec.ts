import { expect, test } from './fixtures';

test.describe.configure({ mode: 'serial' });
test.setTimeout(180_000);

const viewports = [
  { width: 1920, height: 1080 },
  { width: 1440, height: 900 },
  { width: 1366, height: 768 },
  { width: 1024, height: 768 },
  { width: 768, height: 1024 },
  { width: 390, height: 844 },
  { width: 360, height: 800 },
];

function collectErrors(page: import('@playwright/test').Page) {
  const consoleErrors: string[] = [];
  const failedRequests: string[] = [];
  page.on('console', (message) => {
    if (message.type() === 'error') consoleErrors.push(message.text());
  });
  page.on('requestfailed', (request) => {
    failedRequests.push(`${request.url()} :: ${request.failure()?.errorText ?? 'failed'}`);
  });
  return { consoleErrors, failedRequests };
}

test('homepage has no horizontal overflow and keeps a single-line header at every breakpoint', async ({ page }) => {
  const { consoleErrors, failedRequests } = collectErrors(page);

  for (const viewport of viewports) {
    await test.step(`${viewport.width}x${viewport.height}`, async () => {
      await page.setViewportSize(viewport);
      await page.goto('/');
      await expect(page.getByRole('heading', { level: 1 })).toHaveCount(1);

      const metrics = await page.evaluate(() => {
        const root = document.documentElement;
        const links = [...document.querySelectorAll('#customerNavBar a, #customerNavBar button')]
          .filter((el) => (el as HTMLElement).offsetParent !== null)
          .map((el) => Math.round(el.getBoundingClientRect().height));
        return {
          overflow: root.scrollWidth - root.clientWidth,
          tallestControl: links.length ? Math.max(...links) : 0,
          brokenImages: [...document.images].filter((img) => img.complete && img.naturalWidth === 0).map((img) => img.src),
        };
      });

      expect(metrics.overflow, `horizontal overflow at ${viewport.width}px`).toBe(0);
      expect(metrics.tallestControl, `wrapped header control at ${viewport.width}px`).toBeLessThanOrEqual(44);
      expect(metrics.brokenImages, `broken images at ${viewport.width}px`).toEqual([]);
    });
  }

  expect(consoleErrors).toEqual([]);
  expect(failedRequests).toEqual([]);
});

test('hero carousel advances and CTAs point at real routes', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto('/');

  const hero = page.locator('[data-slideshow]');
  await expect(hero).toBeVisible();
  await expect(hero.getByRole('link', { name: /Explore Services/ })).toHaveAttribute('href', /\/services$/);
  await expect(hero.getByRole('link', { name: /Track Application/ })).toHaveAttribute('href', /\/track$/);

  const slides = hero.locator('[data-slide]');
  await expect(slides).toHaveCount(6);
  await expect(slides.nth(0)).toHaveClass(/opacity-100/);

  await hero.getByRole('button', { name: 'Next slide' }).click();
  await expect(slides.nth(1)).toHaveClass(/opacity-100/);
  await expect(slides.nth(0)).toHaveClass(/opacity-0/);

  await hero.getByRole('button', { name: 'Go to slide 4' }).click();
  await expect(slides.nth(3)).toHaveClass(/opacity-100/);
});

test('tracker validates input and forwards a valid tracking code', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto('/');

  const input = page.getByLabel('Booking reference');
  const error = page.locator('#homepageQuickTrackError');

  await page.getByRole('button', { name: 'Track booking' }).click();
  await expect(error).toBeVisible();
  await expect(input).toHaveAttribute('aria-invalid', 'true');

  await input.fill('BROKEN');
  await page.getByRole('button', { name: 'Track booking' }).click();
  await expect(error).toContainText('TDP-XXXX-XXXX');

  await input.fill('TDP-4F2K-9QXA');
  await page.getByRole('button', { name: 'Track booking' }).click();
  await expect(page).toHaveURL(/\/track\?code=TDP-4F2K-9QXA/);
});

test('category cards open dedicated category guides with the real category slug', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto('/');

  const firstCategory = page.locator('#serviceCategoriesSection a').first();
  const href = await firstCategory.getAttribute('href');
  expect(href).toMatch(/\/services\/categories\/[a-z0-9-]+$/);

  await firstCategory.click();
  await expect(page).toHaveURL(/\/services\/categories\/[a-z0-9-]+$/);
  await expect(page.getByRole('heading', { name: /Available in/ })).toBeVisible();

  await page.setViewportSize({ width: 390, height: 844 });
  await page.reload();
  await expect(page.getByRole('heading', { name: /Available in/ })).toBeVisible();
  const hasHorizontalOverflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
  expect(hasHorizontalOverflow).toBe(false);
});

test('mobile drawer opens, traps scroll and closes with Escape', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto('/');

  const drawer = page.locator('#mobileNavDrawer');
  const supportLink = page.getByRole('link', { name: 'Open QA support information' });
  await expect(drawer).not.toBeInViewport();
  await expect(supportLink).toBeVisible();

  await page.getByRole('button', { name: 'Open navigation menu' }).click();
  await expect(drawer).toBeInViewport();
  await expect(page.locator('body')).toHaveClass(/overflow-hidden/);
  await expect(page.locator('.wa-icon')).toHaveCount(0);

  await page.keyboard.press('Escape');
  await expect(drawer).not.toBeInViewport();
  await expect(page.locator('body')).not.toHaveClass(/overflow-hidden/);
  await expect(supportLink).toBeVisible();
});

test('QA mode does not expose live phone or messaging actions', async ({ page }) => {
  await page.goto('/');

  await expect(page.locator('.wa-icon')).toHaveCount(0);
  await expect(page.locator('a[href^="https://wa.me"], a[href^="tel:"]')).toHaveCount(0);
  await expect(page.getByRole('link', { name: 'Open QA support information' })).toBeVisible();
});
