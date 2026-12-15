import { expect, type Locator, type Page } from '@playwright/test';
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
    // Catalog cards render one of several CTA labels depending on the pricing
    // mode ("Request Service", "Request a Quote", "Ask about Availability"),
    // so select the request link by its route shape instead of its copy.
    this.applyLinks = page.locator('#servicesCatalog a[href*="/apply"]');
  }

  async openFirstService(): Promise<void> {
    await this.page.waitForURL(/\/services$/);
    await this.page.waitForLoadState('domcontentloaded');
    const applyLink = this.applyLinks.first();
    await expect(applyLink).toBeVisible();
    await applyLink.click();
    await this.page.waitForURL(/\/services\/[^/]+\/apply/);
  }
}
