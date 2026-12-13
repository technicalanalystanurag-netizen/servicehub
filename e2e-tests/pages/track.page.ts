import { expect, type Locator, type Page } from '@playwright/test';
import { BasePage } from './base.page';

export class TrackPage extends BasePage {
  readonly path = '/track';
  readonly statusHeading: Locator;
  readonly searchInput: Locator;
  readonly searchButton: Locator;

  constructor(page: Page) {
    super(page);
    this.statusHeading = page.getByRole('heading', { name: 'Application Status' });
    this.searchInput = page.getByLabel('Tracking code');
    this.searchButton = page.getByRole('button', { name: /track/i }).first();
  }

  /** The tracking code is embedded in the page URL after a submission. */
  codeFromUrl(): string {
    const code = new URL(this.page.url()).searchParams.get('code');
    if (!code) {
      throw new Error(`No tracking code in URL: ${this.page.url()}`);
    }
    return code;
  }

  async expectBookingVisible(code: string): Promise<void> {
    await expect(this.page).toHaveURL(new RegExp(`code=${code}`));
    await expect(this.page.getByText(code, { exact: true }).first()).toBeVisible();
  }

  async searchByCode(code: string): Promise<void> {
    await this.searchInput.fill(code);
    await this.searchButton.click();
  }
}
