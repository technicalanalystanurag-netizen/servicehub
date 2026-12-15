import { expect, type Locator, type Page } from '@playwright/test';
import { BasePage } from './base.page';

export class LoginPage extends BasePage {
  readonly path = '/login';
  readonly submitButton: Locator;

  constructor(page: Page) {
    super(page);
    this.submitButton = page.getByRole('button', { name: 'Log in' });
  }

  async login(email: string, password: string): Promise<void> {
    await this.goto();
    await this.dismissConsentBanner();
    // Wait for login form to be ready
    await this.page.locator('[name="email"]').waitFor({ state: 'visible' });
    await this.page.locator('[name="email"]').fill(email);
    await this.page.locator('[name="password"]').fill(password);
    await this.submitButton.click();
    await expect(this.page).toHaveURL(/\/dashboard/);
  }

  /**
   * Dismisses the consent banner if it is rendered.
   *
   * The banner ships with `x-cloak` and the application loads no Alpine
   * runtime, so its buttons are never actionable. Waiting for a click that
   * can never succeed is what used to hang the login step, so the dismissal
   * is best-effort, strictly time-bounded, and always falls back to removing
   * the banner from the DOM.
   */
  private async dismissConsentBanner(): Promise<void> {
    const acceptAll = this.page.getByRole('button', { name: 'Accept All' });

    if ((await acceptAll.count()) > 0 && (await acceptAll.isVisible())) {
      await acceptAll.click({ timeout: 2_000 }).catch(() => {
        // The banner is optional; a failed dismissal must not fail the login.
      });
    }

    await this.page.evaluate(() => {
      document.querySelectorAll('#consent-banner').forEach((element) => element.remove());
    }).catch(() => {
      // The banner is optional and may not exist on this page.
    });
  }
}
