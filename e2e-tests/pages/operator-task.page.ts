import type { Page } from '@playwright/test';
import { BasePage } from './base.page';

export class OperatorTaskPage extends BasePage {
  readonly path = '/operator/tasks';
  readonly acceptButton: ReturnType<Page['locator']>;
  readonly inProgressButton: ReturnType<Page['locator']>;
  readonly proofUploadInput: ReturnType<Page['locator']>;
  readonly statusUpdateButton: ReturnType<Page['locator']>;

  constructor(page: Page) {
    super(page);
    this.acceptButton = page.getByRole('button', { name: 'Assign' });
    this.inProgressButton = page.getByRole('button', { name: 'in_progress' });
    this.proofUploadInput = page.locator('input[name="proof_image"]');
    this.statusUpdateButton = page.getByRole('button', { name: 'Submit' });
  }

  async acceptTask(): Promise<void> {
    await this.acceptButton.click();
    await expect(this.page).toHaveURL(/\/operator\/tasks\/[^/]+$/);
  }

  async startProcessing(): Promise<void> {
    await this.inProgressButton.click();
    await expect(this.page.getByText('Task status updated.')).toBeVisible();
  }

  async uploadProof(file: { name: string; mimeType: string; buffer: Buffer }): Promise<void> {
    await this.proofUploadInput.setInputFiles(file);
    await this.statusUpdateButton.click();
    await expect(this.page.getByText('Completion proof uploaded for admin review.')).toBeVisible();
  }
}
