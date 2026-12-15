import { expect, type Page } from '@playwright/test';
import { BasePage } from './base.page';

export interface QuotationData {
  serviceDescription: string;
  processingNotes?: string;
  terms?: string;
  governmentFee: string;
  cafeServiceCharge: string;
  additionalCharges?: string;
  taxAmount?: string;
  discountAmount?: string;
  validUntil: string;
}

/**
 * Admin quotation workflow.
 *
 * - Creation happens on the admin booking processing page
 *   (`/admin/bookings/{id}/process`) and stays on that page with a flash
 *   "Quotation {ref} created as draft."
 * - Sending/revision happens on the quotation management page
 *   (`/admin/quotations/{id}`), reached via the "Manage Quotation" link.
 */
export class AdminQuotationPage extends BasePage {
  readonly path = '/admin/bookings/';

  constructor(page: Page) {
    super(page);
  }

  async gotoProcess(bookingId: number | string): Promise<void> {
    await this.page.goto(`/admin/bookings/${bookingId}/process`);
    await this.page.waitForLoadState('domcontentloaded');
  }

  /** Reads the tracking code shown on the processing page. */
  async trackingCode(): Promise<string> {
    const text = (await this.page.getByTestId('booking-tracking-code').textContent())?.trim() ?? '';
    if (!text) {
      throw new Error('Could not read the booking tracking code from the processing page.');
    }
    return text;
  }

  /** Reads the workflow status shown on the processing page. */
  async workflowStatus(): Promise<string> {
    const text = (await this.page.getByTestId('booking-workflow-status').textContent())?.trim() ?? '';
    if (!text) {
      throw new Error('Could not read the booking workflow status from the processing page.');
    }
    return text;
  }

  /**
   * The processing page's Customer card shows the booking owner's account
   * email, which the lifecycle spec reuses to log in as the owning QA
   * customer. The card is null-safe for guest bookings, so the email line is
   * only present when an email is actually available.
   */
  async customerEmail(): Promise<string> {
    const emailLine = this.page.getByTestId('booking-customer-email');

    // The email line is absent for guest bookings without a captured email,
    // so count first instead of waiting for a locator that never appears.
    if ((await emailLine.count()) === 0) {
      return '';
    }

    const text = (await emailLine.textContent())?.trim() ?? '';
    const match = text.match(/[\w.+-]+@[\w.-]+\.\w+/);
    if (!match) {
      throw new Error('Could not read customer email from the processing page.');
    }
    return match[0];
  }

  async createQuotation(data: QuotationData): Promise<void> {
    await this.page.getByLabel('Service Description').fill(data.serviceDescription);
    await this.page.getByLabel('Government Fee (₹)').fill(data.governmentFee);
    await this.page.getByLabel('Digital Cafe Service Charge (₹)').fill(data.cafeServiceCharge);
    if (data.additionalCharges) {
      await this.page.getByLabel('Additional Charges (₹)').fill(data.additionalCharges);
    }
    if (data.taxAmount) {
      await this.page.getByLabel('Tax Amount (₹)').fill(data.taxAmount);
    }
    if (data.discountAmount) {
      await this.page.getByLabel('Discount (₹)').fill(data.discountAmount);
    }
    await this.page.getByLabel('Valid Until').fill(data.validUntil);
    if (data.processingNotes) {
      await this.page.getByLabel('Processing Notes').fill(data.processingNotes);
    }
    if (data.terms) {
      await this.page.getByLabel('Customer Terms').fill(data.terms);
    }
    await this.page.getByRole('button', { name: 'Create Quotation' }).click();

    // The quotation is only created when the server accepted the pricing, so
    // a missing confirmation is reported with the validation messages the
    // server rendered instead of a bare "element not found".
    await this.page
      .getByText(/Quotation Q-\d{8}-[A-Z0-9]{6} created as draft\./)
      .waitFor({ state: 'visible', timeout: 15_000 })
      .catch(async (error: unknown) => {
        const messages = await this.page
          .locator('p.text-saas-rose, .form-error, [role="alert"]')
          .allInnerTexts()
          .catch(() => [] as string[]);
        throw new Error(
          'The quotation was not created.'
          + (messages.length ? `\n${messages.join('\n')}` : '\n(no validation message was rendered)')
          + `\n${String(error)}`,
        );
      });
  }

  /** Follows the "Manage Quotation" link and returns the quotation reference. */
  async openLatestQuotation(): Promise<string> {
    await this.page.getByRole('link', { name: 'Manage Quotation' }).click();
    await expect(this.page).toHaveURL(/\/admin\/quotations\/\d+$/);
    // The reference is embedded in the breadcrumb ("Quotation Q-YYYYMMDD-XXXXXX").
    const text = (await this.page.getByText(/Q-\d{8}-[A-Z0-9]{6}/).first().textContent()) ?? '';
    const reference = text.match(/Q-\d{8}-[A-Z0-9]{6}/)?.[0] ?? '';
    if (!reference) {
      throw new Error('Could not read the quotation reference on the management page.');
    }
    return reference;
  }

  async sendToCustomer(): Promise<void> {
    await this.page.getByRole('button', { name: 'Send to Customer' }).click();
    await expect(this.page.getByText(/sent to customer\./)).toBeVisible();
  }

  async revise(): Promise<void> {
    await this.page.getByRole('button', { name: 'Revise' }).click();
    await expect(this.page).toHaveURL(/\/admin\/quotations\/\d+$/);
    await expect(this.page.getByText(/Customer approval required again\./)).toBeVisible();
  }
}
