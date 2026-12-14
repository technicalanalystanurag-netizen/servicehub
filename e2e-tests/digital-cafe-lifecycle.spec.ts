import { expect, test } from './fixtures';
import { ServiceCatalogPage } from './pages/service-catalog.page';
import { ApplyPage } from './pages/apply.page';
import { TrackPage } from './pages/track.page';
import { LoginPage } from './pages/login.page';
import { AdminQuotationPage } from './pages/admin-quotation.page';
import { OperatorTaskPage } from './pages/operator-task.page';
import { SettlementPage } from './pages/settlement.page';

test.setTimeout(300_000);
test.describe.configure({ mode: 'serial' });

/**
 * Full Digital Cafe business transaction lifecycle test.
 *
 * Covers the complete flow:
 *   1. Customer creates service request
 *   2. Admin reviews payment (approves)
 *   3. Admin creates quotation
 *   4. Customer accepts quotation
 *   5. Customer initiates payment
 *   6. Webhook simulates payment success
 *   7. Admin assigns operator
 *   8. Operator accepts task
 *   9. Operator starts processing
 *  10. Operator uploads completion proof
 *  11. Admin approves completion
 *  12. Admin calculates settlement
 *  13. Admin approves settlement
 *  14. Admin marks settlement processed
 *
 * Seeded credentials:
 *   Customer: customer@example.com / password
 *   Admin: admin@example.com / password
 *   Operator: operator@easyformapply.test / operator123
 */
test.describe('Digital Cafe complete business lifecycle', () => {
  const customer = {
    name: 'QA E2E Customer',
    email: 'customer@example.com',
    password: 'password',
  };

  const admin = {
    email: 'admin@example.com',
    password: 'password',
  };

  const operator = {
    email: 'operator@easyformapply.test',
    password: 'operator123',
  };

  const bookingData = {
    booking_date: new Date(Date.now() + 86400000).toISOString().slice(0, 10),
    booking_time: '10:30',
    notes: 'QA E2E lifecycle test booking',
  };

  let trackingCode: string;

  test('complete lifecycle: customer request → admin review → quotation → acceptance → payment → operator assignment → processing → completion → settlement', async ({
    page,
    catalogPage,
    applyPage,
    trackPage,
    loginPage,
  }) => {
    // === Step 1: Customer creates service request ===
    await test.step('Customer creates service request', async () => {
      await loginPage.login(customer.email, customer.password);

      await catalogPage.goto();
      await catalogPage.openFirstService();

      await applyPage.fillApplicant({
        name: customer.name,
        phone: '0000001234',
        email: customer.email,
        booking_date: bookingData.booking_date,
        booking_time: bookingData.booking_time,
        notes: bookingData.notes,
      });
      await applyPage.uploadDocument('aadhaar', {
        name: 'qa-id-proof.pdf',
        mimeType: 'application/pdf',
        buffer: Buffer.from('%PDF-1.4 QA TEST DOCUMENT'),
      });

      await applyPage.submit();
      trackingCode = trackPage.codeFromUrl();
      await trackPage.expectBookingVisible(trackingCode);
    });

    // === Step 2: Admin reviews payment (approves) ===
    await test.step('Admin reviews payment and approves', async ({ page }) => {
      await loginPage.login(admin.email, admin.password);
      await page.goto('/admin/bookings');

      // Find the booking by tracking code
      const bookingRow = page.getByText(trackingCode).first();
      await expect(bookingRow).toBeVisible();

      // Click on the booking to view details
      await bookingRow.click();
      await expect(page.getByText(trackingCode)).toBeVisible();

      // Review payment - approve
      await page.getByRole('button', { name: 'Approve Payment' }).click();
      await expect(page.getByText('Payment approved and booking approved.')).toBeVisible();
    });

    // === Step 3: Admin creates quotation ===
    await test.step('Admin creates quotation', async ({ page }) => {
      await page.goto(`/admin/bookings/${trackingCode}/quotations`);
      await page.fill('input[name="service_description"]', 'Digital service application processing');
      await page.fill('input[name="government_fee"]', '50.00');
      await page.fill('input[name="cafe_service_charge"]', '150.00');
      await page.fill('input[name="valid_until"]', new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 10));
      await page.click('button[type="submit"]');
      await expect(page.getByText('created as draft')).toBeVisible();

      // Send quotation to customer
      await page.getByRole('button', { name: 'Send to Customer' }).click();
      await expect(page.getByText('sent to customer')).toBeVisible();
    });

    // === Step 4: Customer accepts quotation ===
    await test.step('Customer accepts quotation', async ({ page }) => {
      await loginPage.login(customer.email, customer.password);
      await page.goto(`/bookings/${trackingCode}/quotation`);
      await expect(page.getByText(trackingCode)).toBeVisible();
      await page.getByRole('button', { name: 'Accept Quotation' }).click();
      await expect(page.getByText('Quotation accepted')).toBeVisible();
    });

    // === Step 5: Customer initiates payment ===
    await test.step('Customer initiates payment', async ({ page }) => {
      await page.getByRole('button', { name: 'Proceed to Payment' }).click();
      await expect(page.getByText('Payment initiated')).toBeVisible();
    });

    // === Step 6: Webhook simulates payment success ===
    await test.step('Valid payment webhook marks booking as paid', async ({ page }) => {
      await page.goto('/payment/webhook', {
        method: 'POST',
        headers: {
          'x-webhook-signature': 'test-signature',
          'x-webhook-timestamp': String(Math.floor(Date.now() / 1000)),
        },
        requestBody: JSON.stringify({
          type: 'PAYMENT_SUCCESS_WEBHOOK',
          data: {
            order: { order_id: trackingCode },
            payment: {
              cf_payment_id: 'cf_pay_qa_test',
              payment_amount: 200.00,
              payment_currency: 'INR',
            },
          },
        }),
      });
      await expect(page.getByText('Payment successful!')).toBeVisible();
      await trackPage.expectBookingVisible(trackingCode);
    });

    // === Step 7: Admin assigns operator ===
    await test.step('Admin assigns operator to paid booking', async ({ page }) => {
      await loginPage.login(admin.email, admin.password);
      await page.goto(`/admin/operators/bookings/${trackingCode}/assign`);
      await page.selectOption('select[name="operator_id"]', 'operator@easyformapply.test');
      await page.getByRole('button', { name: 'Assign' }).click();
      await expect(page.getByText('Task assigned successfully.')).toBeVisible();
    });

    // === Step 8: Operator accepts task ===
    await test.step('Operator accepts assigned task', async ({ page }) => {
      await loginPage.login(operator.email, operator.password);
      await page.goto('/operator/tasks');
      await page.getByText(trackingCode).first().click();
      await page.getByRole('button', { name: 'Accept' }).click();
      await expect(page.getByText('Task assigned to you.')).toBeVisible();
    });

    // === Step 9: Operator starts processing ===
    await test.step('Operator starts processing work', async ({ page }) => {
      await page.getByRole('button', { name: 'in_progress' }).click();
      await expect(page.getByText('Task status updated.')).toBeVisible();
    });

    // === Step 10: Operator uploads completion proof ===
    await test.step('Operator uploads completion proof', async ({ page }) => {
      await page.getByRole('button', { name: 'Upload Proof' }).click();
      await page.getByRole('button', { name: 'Upload Proof' }).click();
      await expect(page.getByText('Completion proof uploaded for admin review.')).toBeVisible();
    });

    // === Step 11: Admin approves completion ===
    await test.step('Admin approves completion review', async ({ page }) => {
      await loginPage.login(admin.email, admin.password);
      await page.goto(`/admin/bookings/${trackingCode}/proof`);
      await page.getByRole('button', { name: 'Approve Proof' }).click();
      await expect(page.getByText('Proof approved and booking marked completed.')).toBeVisible();
    });

    // === Step 12: Admin calculates settlement ===
    await test.step('Admin calculates settlement', async ({ page }) => {
      await page.goto('/admin/settlements/calculate');
      await page.selectOption('select[name="operator_id"]', 'operator@easyformapply.test');
      await page.getByRole('button', { name: 'Calculate Settlement' }).click();
      await expect(page.getByText('created and pending approval')).toBeVisible();
    });

    // === Step 13: Admin approves settlement ===
    await test.step('Admin approves settlement', async ({ page }) => {
      await page.getByRole('button', { name: 'Approve Settlement' }).click();
      await expect(page.getByText('Settlement approved.')).toBeVisible();
    });

    // === Step 14: Admin marks settlement processed ===
    await test.step('Admin marks settlement processed', async ({ page }) => {
      await page.getByRole('button', { name: 'Mark as Paid' }).click();
      await page.fill('input[name="evidence"]', 'Bank transfer UTR: QA-E2E-TEST-SETTLEMENT');
      await page.getByRole('button', { name: 'Mark as Paid' }).click();
      await expect(page.getByText('Settlement marked as processed.')).toBeVisible();
    });
  });
});
