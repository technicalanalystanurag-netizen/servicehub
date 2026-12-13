import { expect, type Locator, type Page } from '@playwright/test';

export abstract class BasePage {
  constructor(protected readonly page: Page) {}

  abstract readonly path: string;

  async goto(): Promise<void> {
    await this.page.goto(this.path);
    await this.page.waitForLoadState('domcontentloaded');
  }

  expectPath(url: string | RegExp): Promise<void> {
    return expect(this.page).toHaveURL(url);
  }

  protected get heading(): Locator {
    return this.page.getByRole('heading', { level: 1 }).first();
  }
}
