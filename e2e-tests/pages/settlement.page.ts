import { expect, type Page } from '@playwright/test';
import { BasePage } from './base.page';

/**
 * Admin settlement desk.
 *
 * - Calculation happens on `/admin/settlements` and redirects to the batch
 *   detail page with the flash "Settlement batch {ref} created and pending
 *   approval."
 * - Approve / process / reverse actions live on the batch detail page.
 *
 * The calculation endpoint has no booking filter: it sweeps in every
 * completed and paid booking of the selected operator. The suite therefore
 * asserts the batch contents explicitly so an unrelated booking can never be
 * settled unnoticed.
 */
export class SettlementPage extends BasePage {
  readonly path = '/admin/settlements';

  constructor(page: Page) {
    super(page);
  }

  async gotoIndex(): Promise<void> {
    await this.page.goto(this.path);
    await this.page.waitForLoadState('domcontentloaded');
  }

  /** Calculates a settlement for the given operator and lands on the batch page. */
  async calculate(operatorName: string, notes?: string): Promise<void> {
    await this.gotoIndex();
    const option = this.page.locator('select[name="operator_id"] option', { hasText: operatorName }).first();
    const value = await option.getAttribute('value');
    if (!value) {
      throw new Error(`Operator option not found for: ${operatorName}`);
    }
    await this.page.selectOption('select[name="operator_id"]', value);
    if (notes) {
      await this.page.fill('textarea[name="notes"]', notes);
    }
    await this.page.getByRole('button', { name: 'Calculate Settlement' }).click();
    await expect(this.page).toHaveURL(/\/admin\/settlements\/\d+$/);
    await expect(this.page.getByText(/Settlement batch .* created and pending approval\./)).toBeVisible();
  }

  /**
   * Asserts the freshly calculated batch holds exactly the fixture booking and
   * that the fixture's own settlement row carries the expected cafe charge.
   *
   * The assertions are scoped to the fixture row: the batch's global totals
   * are never used as the oracle, because a totals figure cannot prove *which*
   * booking was settled. The item-row count is still asserted, because the
   * production sweep has no booking filter and could otherwise settle an
   * unrelated booking unnoticed.
   */
  async expectFixtureItem(trackingCode: string, cafeCharge: string): Promise<void> {
    // `tbody` holds one row per settlement item; the aggregated totals live
    // in the table's `tfoot`, so they are never matched here.
    const itemRows = this.page.locator('table tbody tr');
    await expect(itemRows).toHaveCount(1);

    const fixtureRow = itemRows.first();
    await expect(fixtureRow.locator('td').nth(0)).toHaveText(trackingCode);
    await expect(fixtureRow.locator('td').nth(2)).toHaveText(`₹${cafeCharge}`);
  }

  async approve(): Promise<void> {
    await this.page.getByRole('button', { name: 'Approve Settlement' }).click();
    await expect(this.page.getByText('Settlement approved.')).toBeVisible();
  }

  async markAsPaid(evidence: string): Promise<void> {
    await this.page.fill('input[name="evidence"]', evidence);
    await this.page.getByRole('button', { name: 'Mark as Paid' }).click();
    await expect(this.page.getByText('Settlement marked as processed.')).toBeVisible();
  }

  async reverse(reason: string): Promise<void> {
    await this.page.fill('input[name="reversal_reason"]', reason);
    await this.page.getByRole('button', { name: 'Reverse Settlement' }).click();
    await expect(this.page.getByText('Settlement reversed.')).toBeVisible();
  }
}
