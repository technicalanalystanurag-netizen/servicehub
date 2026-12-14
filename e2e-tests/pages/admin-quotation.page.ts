import type { Page } from '@playwright/test';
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

export class AdminQuotationPage extends BasePage {
  readonly path = '/admin/bookings/';
  readonly referenceNumber: ReturnType<Page['locator']>;

  constructor(page: Page) {
    super(page);
    this.referenceNumber = page.getByText(/^Q-\d{8}-[A-Z0-9]{6}$/);
  }

  async createQuotation(data: QuotationData): Promise<void> {
    await this.page.fill('input[name="service_description"]', data.serviceDescription);
    if (data.processingNotes) {
      await this.page.fill('textarea[name="processing_notes"]', data.processingNotes);
    }
    if (data.terms) {
      await this.page.fill('textarea[name="terms"]', data.terms);
    }
    await this.page.fill('input[name="government_fee"]', data.governmentFee);
    await this.page.fill('input[name="cafe_service_charge"]', data.cafeServiceCharge);
    if (data.additionalCharges) {
      await this.page.fill('input[name="additional_charges"]', data.additionalCharges);
    }
    if (data.taxAmount) {
      await this.page.fill('input[name="tax_amount"]', data.taxAmount);
    }
    if (data.discountAmount) {
      await this.page.fill('input[name="discount_amount"]', data.discountAmount);
    }
    await this.page.fill('input[name="valid_until"]', data.validUntil);
    await this.page.click('button[type="submit"]');
    await this.page.waitForURL(/\/admin\/bookings\/\d+\/quotations$/);
  }
}
