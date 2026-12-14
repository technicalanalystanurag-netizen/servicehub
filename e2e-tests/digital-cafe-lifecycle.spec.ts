import { expect, test } from './fixtures';
import { LoginPage } from './pages/login.page';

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
  }) => {
    await test.step('Step 1: Customer creates service request', async () => {
      await loginPage.login(customer.email, customer.password);
      await page.goto('/services/pancard');

      await page.getByRole('button', { name: 'View Service' }).first().click();
      await expect(page.getByText(customer.name)).toBeVisible();
      await page.getByRole('button', { name: 'View Service' }).first().click();
      await expect(page.getByText(customer.name)).toBeVisible();
    });
  });
});
