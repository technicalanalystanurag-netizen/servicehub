import { expect, type Locator, type Page } from '@playwright/test';
import { BasePage } from './base.page';

export interface AssignedTask {
  bookingId: string;
  trackingCode: string;
}

/**
 * Operator portal workflow.
 *
 * - `/operator/tasks` lists unassigned `pending` bookings with an
 *   "Assign to Me" form per row. Each row carries the booking tracking code
 *   in `data-tracking-code`, so a specific fixture can be targeted instead of
 *   whatever happens to be rendered first. Assigning redirects to the operator
 *   dashboard with the flash "Task assigned to you."
 * - `/operator/tasks/{id}` holds the labelled status form ("New Status",
 *   "Remarks (Optional)", "Update Status") and a conditional proof upload form
 *   (only while the task is in_progress / needs_info).
 */
export class OperatorTaskPage extends BasePage {
  readonly path = '/operator/tasks';
  readonly proofImageInput: Locator;

  /** Upper bound on pagination hops while looking for a fixture row. */
  private static readonly maxTaskPages = 10;

  constructor(page: Page) {
    super(page);
    this.proofImageInput = page.getByLabel('Upload Final Slip / Result PDF');
  }

  async login(email: string, password: string): Promise<void> {
    await this.page.goto('/operator/login');
    await this.page.locator('[name="email"]').fill(email);
    await this.page.locator('[name="password"]').fill(password);
    await this.page.getByRole('button', { name: 'Sign In' }).click();
    await expect(this.page).toHaveURL(/\/operator\/dashboard/);
  }

  /**
   * Assigns the unassigned pending booking with the given tracking code and
   * returns its identifiers.
   *
   * The row is looked up by tracking code so the suite always drives the
   * fixture it selected in the QA database, never an arbitrary row. The list
   * is paginated, so the lookup walks the pager (bounded) before giving up.
   */
  async assignAvailable(trackingCode: string): Promise<AssignedTask> {
    await this.page.goto(this.path);

    const row = this.page.locator(`tr[data-tracking-code="${trackingCode}"]`);
    for (let pageNumber = 1; pageNumber <= OperatorTaskPage.maxTaskPages; pageNumber += 1) {
      if ((await row.count()) > 0) {
        break;
      }

      const nextPage = this.page.locator('a[rel="next"]').first();
      if ((await nextPage.count()) === 0 || !(await nextPage.isEnabled())) {
        break;
      }

      await nextPage.click();
      await this.page.waitForLoadState('domcontentloaded');
    }

    await row.waitFor({ state: 'visible' });

    const form = row.locator('form[action*="/operator/tasks/"]');
    const action = await form.getAttribute('action');
    const match = action?.match(/\/operator\/tasks\/(\d+)\/assign/);
    if (!match) {
      throw new Error(`Could not resolve the booking id from the assign action: ${action}`);
    }

    await form.getByRole('button', { name: 'Assign to Me' }).click();
    await expect(this.page).toHaveURL(/\/operator\/dashboard/);
    await expect(this.page.getByText('Task assigned to you.')).toBeVisible();

    return { bookingId: match[1], trackingCode };
  }

  async openTask(bookingId: number | string): Promise<void> {
    await this.page.goto(`/operator/tasks/${bookingId}`);
    await this.page.waitForLoadState('domcontentloaded');
  }

  async setStatus(status: 'accepted' | 'in_progress' | 'needs_info' | 'completed' | 'rejected', remarks?: string): Promise<void> {
    await this.page.getByLabel('New Status').selectOption(status);
    if (remarks) {
      await this.page.getByLabel('Remarks (Optional)').fill(remarks);
    }
    await this.page.getByRole('button', { name: 'Update Status' }).click();
    await expect(this.page.getByText('Task status updated.')).toBeVisible();
  }

  /**
   * Submits the completion proof. The proof form only exists while the task
   * status is in_progress or needs_info, so set the status first.
   */
  async uploadProof(file: { name: string; mimeType: string; buffer: Buffer }): Promise<void> {
    await expect(this.proofImageInput).toBeVisible();
    await this.proofImageInput.setInputFiles(file);
    await this.page.getByRole('button', { name: 'Submit Proof' }).click();
    await expect(this.page.getByText('Completion proof uploaded for admin review.')).toBeVisible();
  }
}
