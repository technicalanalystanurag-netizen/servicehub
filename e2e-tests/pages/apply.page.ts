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
  /** "Describe Specific Work" */
  workDescription?: string;
  /** "Other Work" */
  otherWork?: string;
}

export interface UploadFile {
  name: string;
  mimeType: string;
  buffer: Buffer;
}

export class ApplyPage extends BasePage {
  readonly path = '/services';
  /** The server-rendered apply form. */
  readonly form: Locator;
  readonly submitButton: Locator;
  readonly documentsReceivedOnTrack: Locator;
  /** One file input per published checklist item, in checklist order. */
  readonly checklistInputs: Locator;
  readonly checklistLabels: Locator;
  readonly applicantName: Locator;
  readonly whatsappNumber: Locator;
  readonly applicantEmail: Locator;
  readonly bookingDate: Locator;
  readonly bookingTime: Locator;
  readonly customerNotes: Locator;
  readonly workDescription: Locator;
  readonly otherWork: Locator;

  constructor(page: Page) {
    super(page);
    this.form = page.locator('#application-form');
    // Every field is addressed by the request field name it posts under.
    // The apply page renames its labels and reorders its sections whenever
    // the catalogue is redesigned, but the field names are the controller's
    // validation contract and do not change with the layout.
    this.submitButton = this.form.locator('button[type="submit"]');
    this.documentsReceivedOnTrack = page.getByRole('heading', { name: 'Documents Received' });
    this.checklistInputs = this.form.locator('input[name^="documents["]');
    this.checklistLabels = this.form.locator('label[for^="document-checklist-"]');
    this.applicantName = this.form.locator('input[name="customer_name"]');
    this.whatsappNumber = this.form.locator('input[name="whatsapp_number"]');
    this.applicantEmail = this.form.locator('input[name="customer_email"]');
    this.bookingDate = this.form.locator('input[name="booking_date"]');
    this.bookingTime = this.form.locator('input[name="booking_time"]');
    this.customerNotes = this.form.locator('textarea[name="customer_notes"]');
    this.workDescription = this.form.locator('textarea[name="work_description"]');
    this.otherWork = this.form.locator('input[name="other_work"]');
  }

  async fillApplicant(applicant: Applicant): Promise<void> {
    await this.applicantName.fill(applicant.name);
    await this.whatsappNumber.fill(applicant.phone);
    if (applicant.email) {
      await this.applicantEmail.fill(applicant.email);
    }
    if (applicant.workDescription) {
      await this.workDescription.fill(applicant.workDescription);
    }
    if (applicant.otherWork) {
      await this.otherWork.fill(applicant.otherWork);
    }
    await this.bookingDate.fill(applicant.date);
    await this.bookingTime.fill(applicant.time);
    if (applicant.notes) {
      await this.customerNotes.fill(applicant.notes);
    }
  }

  /**
   * The labels of the service's published document checklist, in order.
   *
   * The checklist is service specific, so the E2E suite reads the labels from
   * the form instead of hard-coding them.
   */
  async readChecklistLabels(): Promise<string[]> {
    await this.checklistLabels.first().waitFor({ state: 'visible' });

    return (await this.checklistLabels.allInnerTexts()).map((label) => label.trim());
  }

  /** Upload a file into the checklist slot at the given index. */
  async uploadChecklistDocument(index: number, file: UploadFile): Promise<void> {
    await this.checklistInputs.nth(index).setInputFiles(file);
  }

  /** Upload a file into the free-form "drag and drop" uploader. */
  async uploadAdditionalDocument(file: UploadFile): Promise<void> {
    await this.form.locator('[name="additional_documents[]"]').setInputFiles(file);
  }

  /**
   * Submits the application form and waits for the tracking page.
   *
   * The submit response is inspected before the navigation is awaited, so a
   * rejected submission (a validation error, the duplicate-submission guard
   * or a throttled request) fails immediately with the server's own status
   * and message instead of burning the whole test budget on a URL wait that
   * can never succeed.
   */
  async submit(): Promise<void> {
    const [response] = await Promise.all([
      this.page.waitForResponse(
        (candidate) => candidate.request().method() === 'POST' && candidate.url().includes('/apply'),
        { timeout: 60_000 },
      ),
      this.submitButton.click(),
    ]);

    const status = response.status();

    if (status >= 400) {
      const retryAfter = response.headers()['retry-after'];
      const detail = await this.visiblePageText();
      throw new Error(
        `The application form was rejected with HTTP ${status}`
        + (retryAfter ? ` (retry-after ${retryAfter}s)` : '')
        + `.\n${detail}`,
      );
    }

    await this.page.waitForURL(/\/track\?code=/, { timeout: 60_000 }).catch(async (error: unknown) => {
      const detail = await this.visiblePageText();
      throw new Error(`The application form did not reach the tracking page.\n${detail}\n${String(error)}`);
    });
  }

  /** The visible text of the page, used to explain a failed submission. */
  private async visiblePageText(): Promise<string> {
    const text = await this.page.locator('body').innerText().catch(() => '');
    return text.replace(/\s+/g, ' ').trim().slice(0, 600);
  }
}
