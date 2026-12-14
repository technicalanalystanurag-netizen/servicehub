import type { Page } from '@playwright/test';
import { BasePage } from './base.page';

export class SettlementPage extends BasePage {
  readonly path = '/admin/settlements';
  readonly calculateButton: ReturnType<Page['locator']>;
  readonly approveButton: ReturnType<Page['locator']>;
  readonly processButton: ReturnType<Page['locator']>;
  readonly reverseButton: ReturnType<Page['locator']>;

  constructor(page: Page) {
    super(page);
    this.calculateButton = page.getByRole('button', { name: 'Calculate Settlement' });
    this.approveButton = page.getByRole('button', { name: 'Approve Settlement' });
    this.processButton = page.getByRole('button', { name: 'Mark as Paid' });
    this.reverseButton = page.getByRole('button', { name: 'Reverse Settlement' });
  }

  async createSettlement(operatorName: string, notes?: string): Promise<void> {
    await this.page.selectOption('select[name="operator_id"]', operatorName);
    if (notes) {
      await this.page.fill('textarea[name="notes"]', notes);
    }
    await this.calculateButton.click();
    await expect(this.page.getByText('Settlement batch ')).toBeVisible();
    await expect(this.page.getByText('created and pending approval')).toBeVisible();
  }

  async approveSettlement(): Promise<void> {
    await this.approveButton.click();
    await expect(this.page.getByText('Settlement approved.')).toBeVisible();
  }

  async markAsPaid(evidence: string): Promise<void> {
    await this.processButton.fill(evidence);
    await this.processButton.click();
    await expect(this.page.getByText('Settlement marked as processed.')).toBeVisible();
  }

  async reverseSettlement(reason: string): Promise<void> {
    await this.reverseButton.fill(reason);
    await this.reverseButton.click();
    await expect(this.page.getByText('Settlement reversed.')).toBeVisible();
  }
}
