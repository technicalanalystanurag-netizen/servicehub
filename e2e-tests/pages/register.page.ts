import { expect, type Locator, type Page } from '@playwright/test';
import { BasePage } from './base.page';

export interface NewUser {
  name: string;
  email: string;
  password: string;
}

export class RegisterPage extends BasePage {
  readonly path = '/register';
  readonly submitButton: Locator;

  constructor(page: Page) {
    super(page);
    this.submitButton = page.getByRole('button', { name: 'Create Account' });
  }

  private field(name: string): Locator {
    return this.page.locator(`[name="${name}"]`);
  }

  async register(user: NewUser): Promise<void> {
    await this.goto();
    await this.field('name').fill(user.name);
    await this.field('email').fill(user.email);
    await this.field('password').fill(user.password);
    await this.field('password_confirmation').fill(user.password);
    await this.submitButton.click();
    await expect(this.page).toHaveURL(/\/verify-email/);
  }
}
