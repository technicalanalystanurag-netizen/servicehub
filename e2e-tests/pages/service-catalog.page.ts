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
    this.applyLinks = page.getByRole('link', { name: /^request service$/i });
  }

  async openFirstService(): Promise<void> {
    await this.applyLinks.first().click();
    await this.page.waitForURL(/\/services\/[^/]+\/apply/);
  }
}
