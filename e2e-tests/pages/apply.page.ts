import type { Locator, Page } from '@playwright/test';
import { BasePage } from './base.page';

export interface Applicant {
  name: string;
  phone: string;
  email?: string;
  /** yyyy-mm-dd */
  date: string;
  /** HH:mm */
  time: string;
  notes?: string;
}

export class ApplyPage extends BasePage {
  readonly path = '/services';
  readonly submitButton: Locator;
  readonly documentsReceivedOnTrack: Locator;

  constructor(page: Page) {
    super(page);
    this.submitButton = page.getByRole('button', { name: 'Send service request' });
    this.documentsReceivedOnTrack = page.getByRole('heading', { name: 'Documents Received' });
  }

  async fillApplicant(applicant: Applicant): Promise<void> {
    await this.page.getByLabel(/Full Name/).fill(applicant.name);
    await this.page.getByLabel(/WhatsApp Number/).fill(applicant.phone);
    if (applicant.email) {
      await this.page.getByLabel('Email Address').fill(applicant.email);
    }
    await this.page.getByLabel(/Booking Date/).fill(applicant.date);
    await this.page.getByLabel(/Booking Time/).fill(applicant.time);
    if (applicant.notes) {
      await this.page.getByLabel('Additional Notes (Optional)').fill(applicant.notes);
    }
  }

  async uploadDocument(kind: 'aadhaar' | 'photo' | 'signature' | 'marksheet' | 'other', file: {
    name: string;
    mimeType: string;
    buffer: Buffer;
  }): Promise<void> {
    await this.page.locator(`[name="documents[${kind}]"]`).setInputFiles(file);
  }

  async submit(): Promise<void> {
    await this.submitButton.click();
    await this.page.waitForURL(/\/track\?code=/);
  }
}
