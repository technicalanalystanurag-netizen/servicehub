import { expect, test } from './fixtures';
import {
  findQaLifecycleFixture,
  listSettlementEligibleBookings,
  readQaBookingState,
} from './helpers/qa-database';
import { requiredQaPassword } from './helpers/test-data';

/**
 * Full Digital Cafe lifecycle against the isolated QA runtime.
 *
 * QA fixture accounts come from `QaDemoDataSeeder` and share one password
 * supplied via QA_DEMO_PASSWORD. The single serial test walks one QA-scoped
 * `pending` booking through every role:
 *
 *   operator   assigns the pending booking to itself
 *   admin      creates and sends a quotation
 *   customer   accepts the quotation and completes the QA payment
 *   operator   moves the task to in_progress and uploads completion proof
 *   admin      approves completion, then settles (calculate → approve →
 *              process → reverse)
 *
 * The fixture is resolved from the QA database by tracking code, so the test
 * always drives the booking it selected and asserts that tracking code before
 * and after completion.
 *
 * Roles share one browser context, so cookies are cleared between role
 * switches. Operator sessions are separate from web sessions.
 */
test.describe('Digital Cafe full lifecycle (QA runtime)', () => {
  let qaPassword = '';

  test.beforeAll(() => {
    // A missing QA_DEMO_PASSWORD is a hard failure, never a skip: a silently
    // skipped lifecycle suite would be indistinguishable from a green run.
    qaPassword = requiredQaPassword();
  });

  /**
   * The cafe service charge quoted for the fixture booking.
   *
   * A fixed-price service keeps its approved catalogue charge, so the amount
   * is read from the fixture's service instead of being hard-coded. The
   * settlement assertion reuses the same value, so the expected amount can
   * never drift away from the amount the quotation was actually created with.
   */
  let cafeServiceCharge = '';

  const validUntil = (() => {
    const date = new Date();
    date.setDate(date.getDate() + 7);
    return date.toISOString().slice(0, 10);
  })();

  const proofFile = {
    name: 'qa-completion-proof.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from(
      '%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\nxref\n0 4\n0000000000 65535 f \ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n0\n%%EOF\n',
      'utf8',
    ),
  };

  test('quotation → payment → processing → completion → settlement', async ({
    page,
    loginPage,
    adminQuotationPage,
    operatorTaskPage,
    settlementPage,
  }) => {
    // The suite performs roughly 45 HTTP round-trips against a cold PHP
    // development server, and a single page load costs several seconds when
    // the machine is busy. Measured on this workstation: 174 s when it is
    // idle and 240 s while another build runs in parallel, which expired the
    // budget three seconds after the final request had already succeeded.
    // The budget therefore covers the contended case instead of failing on
    // the last assertion.
    test.setTimeout(420_000);

    const password = qaPassword || requiredQaPassword();
    const admin = { email: 'qa.admin@example.test', password };
    const operator = { email: 'qa.operator01@example.test', password };

    // --- Step 0: resolve the QA-scoped fixture ----------------------------
    const fixture = findQaLifecycleFixture();
    expect(fixture.trackingCode).toMatch(/^TDP-QA\d{2}-\d{4}$/);
    expect(fixture.customerEmail).toMatch(/@example\.test$/);
    cafeServiceCharge = fixture.cafeServiceCharge;
    expect(Number(cafeServiceCharge)).toBeGreaterThan(0);

    // --- Step 1: operator assigns the fixture booking ---------------------
    await operatorTaskPage.login(operator.email, operator.password);
    const assigned = await operatorTaskPage.assignAvailable(fixture.trackingCode);
    expect(assigned.trackingCode).toBe(fixture.trackingCode);
    expect(assigned.bookingId).toBe(String(fixture.bookingId));

    // --- Step 2: admin creates and sends a quotation ----------------------
    await page.context().clearCookies();
    await loginPage.login(admin.email, admin.password);
    await adminQuotationPage.gotoProcess(fixture.bookingId);

    // The processing page must still describe the fixture booking.
    expect(await adminQuotationPage.trackingCode()).toBe(fixture.trackingCode);
    const customerEmail = await adminQuotationPage.customerEmail();
    expect(customerEmail).toBe(fixture.customerEmail);

    await adminQuotationPage.createQuotation({
      serviceDescription: `E2E lifecycle quotation for ${fixture.trackingCode}`,
      processingNotes: 'Synthetic QA request. Do not contact any real government portal.',
      terms: 'QA E2E terms: service charge is the only Digital Cafe revenue.',
      governmentFee: '0.00',
      cafeServiceCharge,
      additionalCharges: '0.00',
      taxAmount: '0.00',
      discountAmount: '0.00',
      validUntil,
    });
    const reference = await adminQuotationPage.openLatestQuotation();
    expect(reference).toMatch(/^Q-\d{8}-[A-Z0-9]{6}$/);
    await adminQuotationPage.sendToCustomer();

    // --- Step 3: customer accepts and pays via the QA checkout ------------
    await page.context().clearCookies();
    await loginPage.login(customerEmail, password);
    await page.goto(`/bookings/${fixture.bookingId}/quotation`);
    await page.getByRole('button', { name: 'Accept Quotation' }).click();
    await expect(page.getByText('Quotation accepted. You can now proceed to payment.')).toBeVisible();

    await page.getByRole('button', { name: 'Proceed to Payment' }).click();
    await page.waitForURL(/\/track(\?|$)/, { timeout: 30_000 });
    await expect(page.getByText(/Payment successful/)).toBeVisible();

    const paidState = readQaBookingState(fixture.trackingCode);
    expect(paidState.isTest).toBe(true);
    expect(paidState.paymentStatus).toBe('paid');
    // The two seeded QA uploads and the generated receipt are all stored
    // encrypted at rest, so every document of the fixture decrypts and none
    // of them is left as readable bytes.
    expect(paidState.encryptedDocuments).toBe(3);
    expect(paidState.plaintextDocuments).toBe(0);
    expect(paidState.otherDiskDocuments).toBe(0);
    expect(paidState.documentCount).toBe(3);

    // --- Step 4: operator processes the task and uploads proof ------------
    await page.context().clearCookies();
    await operatorTaskPage.login(operator.email, operator.password);
    await operatorTaskPage.openTask(fixture.bookingId);
    await operatorTaskPage.setStatus('in_progress', 'E2E lifecycle processing in progress.');
    await operatorTaskPage.uploadProof(proofFile);

    // --- Step 5: admin completes the booking ------------------------------
    await page.context().clearCookies();
    await loginPage.login(admin.email, admin.password);
    await adminQuotationPage.gotoProcess(fixture.bookingId);
    expect(await adminQuotationPage.trackingCode()).toBe(fixture.trackingCode);
    await page.getByLabel('Completion Notes (Optional)').fill('E2E lifecycle completion approved.');
    await page.getByRole('button', { name: 'Mark Complete' }).click();
    await expect(page.getByText('Booking marked as completed and customer notified.')).toBeVisible();

    // The same booking must still be the one shown after completion.
    await adminQuotationPage.gotoProcess(fixture.bookingId);
    expect(await adminQuotationPage.trackingCode()).toBe(fixture.trackingCode);
    expect(await adminQuotationPage.workflowStatus()).toBe('Completed');

    const completedState = readQaBookingState(fixture.trackingCode);
    expect(completedState.status).toBe('completed');
    expect(completedState.paymentStatus).toBe('paid');
    // The operator proof is encrypted at rest as a booking document of its
    // own, so completing the task adds exactly one encrypted document to the
    // three the paid state already had. Nothing is left readable on a disk
    // that is not the encrypted document disk.
    expect(completedState.encryptedDocuments).toBe(paidState.encryptedDocuments + 1);
    expect(completedState.encryptedDocuments).toBe(4);
    expect(completedState.plaintextDocuments).toBe(0);
    expect(completedState.otherDiskDocuments).toBe(0);
    expect(completedState.documentCount).toBe(paidState.documentCount + 1);
    expect(completedState.documentCount).toBe(4);

    // --- Step 6: settlement calculate → approve → process → reverse -------
    // The settlement endpoint sweeps in every eligible booking of the
    // operator, so refuse to run it when it would settle anything else.
    const eligible = listSettlementEligibleBookings(operator.email);
    expect(eligible.map((booking) => booking.trackingCode)).toEqual([fixture.trackingCode]);

    await settlementPage.calculate('QA Operator 01', 'E2E lifecycle settlement batch.');
    await settlementPage.expectFixtureItem(fixture.trackingCode, cafeServiceCharge);
    await settlementPage.approve();
    await settlementPage.markAsPaid('QA-UTR-E2E-0001');
    await settlementPage.reverse('E2E lifecycle reversal after simulated payout.');
  });
});
