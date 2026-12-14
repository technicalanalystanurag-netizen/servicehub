import type { Locator, Page } from '@playwright/test';
import { BasePage } from './base.page';

export class ServiceCatalogPage extends BasePage {
  readonly path = '/services';
  readonly catalog: Locator;
  readonly howItWorks: Locator;
  readonly applyLinks: Locator;

  constructor(page: Page) {
    super(page);
    this.catalog = page.locator('#servicesCatalog');
    this.howItWorks = page.locator('#howItWorksSection');
    this.applyLinks = page.locator('a', { hasText: /View service/i });
  }

  async openFirstService(): Promise<void> {
    await this.page.waitForURL(/\/services$/);
    await this.page.waitForLoadState('domcontentloaded');
    const count = await this.applyLinks.count();
    if (count === 0) {
      // Fallback: click first service card link
      await this.page.locator('article a').first().click();
    } else {
      await this.applyLinks.first().click();
    }
    await this.page.waitForURL(/\/services\/[^/]+\/apply/);
  }
}
