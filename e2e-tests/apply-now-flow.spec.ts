import { expect, test } from './fixtures';
import { readQaBookingState, readQaWorkStartedNotification } from './helpers/qa-database';
import {
  SEEDED_CUSTOMER,
  requiredQaPassword,
  sampleImageUpload,
  sampleUpload,
  tomorrow,
  uniqueEmail,
  uniquePhone,
} from './helpers/test-data';

/**
 * The "Apply Now" journey the customer asked for, end to end in a browser:
 *
 *   catalogue  → "Apply Now" opens the service application form
 *   form       → details + the service's own document checklist
 *   tracking   → demo QR + payment screenshot + final submit to the desk
 *   desk       → the admin sees the full ticket, accepts it and starts work
 *   customer   → the tracking page reports the start date and the ETA
 *
 * Every step is driven through the real UI; the database is only read to
 * prove the durable side effects (encrypted documents, notification log).
 */
test.describe('Apply Now journey (QA runtime)', () => {
  const serviceSlug = 'qa-caste-certificate';
  const serviceName = 'Caste Certificate Assistance';

  test('apply → payment proof → admin desk → work started with an ETA @smoke', async ({
    page,
    catalogPage,
    applyPage,
    trackPage,
    loginPage,
  }) => {
    // The journey performs roughly a dozen page loads against a cold PHP
    // development server, and a single page load costs several seconds when
    // the machine is busy. Measured on this workstation: 120 s while another
    // build runs in parallel, which is half of the previous budget, so the
    // budget covers the contended case as well.
    test.setTimeout(300_000);

    const password = requiredQaPassword();
    const applicant = {
      name: 'QA Apply Now Applicant',
      phone: uniquePhone(),
      email: uniqueEmail('apply-now'),
      date: tomorrow(),
      time: '11:15',
      notes: 'QA TEST DATA — synthetic Apply Now journey.',
      workDescription: 'QA synthetic work description for the caste certificate desk.',
      otherWork: 'QA synthetic additional work note.',
    };

    // --- Step 1: the "Apply Now" CTA opens the application form ----------
    await loginPage.login(SEEDED_CUSTOMER.email, password);

    await test.step('the catalogue card offers Apply Now', async () => {
      await catalogPage.goto();
      await page.getByRole('searchbox', { name: 'Search available services' }).fill(serviceName);
      await page.getByRole('button', { name: 'Search' }).click();

      const card = page.locator('article')
        .filter({ has: page.locator(`a[href$="/services/${serviceSlug}"]`) })
        .first();
      await expect(card).toBeVisible();

      const applyNow = card.getByRole('link', { name: /Apply Now/i });
      await expect(applyNow).toBeVisible();
      await applyNow.click();
      await expect(page).toHaveURL(new RegExp(`/services/${serviceSlug}/apply$`));
      await expect(page.locator('#application-form')).toBeVisible();
    });

    // --- Step 2: the checklist-driven application form --------------------
    let checklistLabels: string[] = [];

    await test.step('the form asks for the described work and the checklist documents', async () => {
      await expect(page.getByRole('heading', { name: 'Describe Specific Work' })).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Required Documents' })).toBeVisible();
      await expect(page.getByText('Click or Drag & Drop Documents Here')).toBeVisible();

      checklistLabels = await applyPage.readChecklistLabels();
      expect(checklistLabels.length).toBeGreaterThan(1);

      await applyPage.fillApplicant(applicant);
      await applyPage.uploadChecklistDocument(0, sampleUpload());
      await applyPage.uploadChecklistDocument(1, sampleImageUpload());
    });

    let code = '';

    await test.step('submitting the form returns a tracking code', async () => {
      await applyPage.submit();
      code = trackPage.codeFromUrl();
      expect(code).toMatch(/\S+/);
      await trackPage.expectBookingVisible(code);
    });

    // --- Step 3: the tracking page offers the demo QR and the payment step -
    await test.step('the tracking page shows the demo QR and the payment step', async () => {
      await expect(page.getByRole('heading', { name: 'Step 2: Payment (Demo QR)' })).toBeVisible();
      await expect(page.getByAltText('Demo payment QR')).toBeVisible();

      // The QA runtime deliberately disables outbound WhatsApp, so the share
      // link is only rendered when the runtime configures an admin number.
      // When it is rendered it must deep-link to WhatsApp and carry the
      // tracking details of this very request.
      const whatsapp = page.getByRole('link', { name: 'Share Screenshot on WhatsApp' });
      if ((await whatsapp.count()) > 0) {
        const href = await whatsapp.getAttribute('href');
        expect(href).toContain('wa.me');
        expect(href).toContain(code);
      }
    });

    await test.step('the customer attaches the payment screenshot', async () => {
      await page.locator('#payment_screenshot').setInputFiles(sampleImageUpload());
      await page.getByRole('button', { name: 'Submit Payment Screenshot' }).click();
      await expect(page.getByText(/Screenshot uploaded/).first()).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Step 3: Submit to Admin Desk' })).toBeVisible();
    });

    await test.step('the customer submits the request to the admin desk', async () => {
      await page.getByRole('button', { name: 'Submit to Admin Desk' }).click();
      await expect(page.getByText(/Submitted on/).first()).toBeVisible();
    });

    await test.step('the documents and the payment proof are stored encrypted', async () => {
      const savedBooking = readQaBookingState(code);
      expect(savedBooking).toMatchObject({
        documentCount: 3,
        encryptedDocuments: 3,
        plaintextDocuments: 0,
        otherDiskDocuments: 0,
      });
    });

    // --- Step 4: the desk sees the whole ticket and starts the work --------
    await test.step('the admin queue shows the submitted details', async () => {
      await page.context().clearCookies();
      await loginPage.login('qa.admin@example.test', password);
      await page.goto(`/admin/requests?q=${encodeURIComponent(code)}`);

      const row = page.locator('tr').filter({ hasText: code });
      await expect(row).toHaveCount(1);
      await expect(row).toContainText(serviceName);
      await expect(row).toContainText(applicant.workDescription);
      await expect(row).toContainText('Payment screenshot');
      await expect(row).toContainText('Uploaded');
    });

    await test.step('the admin accepts the request', async () => {
      const row = page.locator('tr').filter({ hasText: code });
      await row.getByRole('button', { name: 'Accept' }).click();
      await expect(page.getByText('Request accepted.')).toBeVisible();

      await page.goto(`/admin/requests?q=${encodeURIComponent(code)}`);
      await expect(page.locator('tr').filter({ hasText: code })).toContainText('Start');
    });

    await test.step('the admin starts the work and the customer is notified', async () => {
      const row = page.locator('tr').filter({ hasText: code });
      await row.getByRole('button', { name: 'Start' }).click();
      await expect(
        page.getByText('Work started. Customer has been notified by email with estimated completion time.'),
      ).toBeVisible();

      const notification = readQaWorkStartedNotification(code);
      expect(notification).not.toBeNull();
      expect(notification?.eventType).toBe('booking_work_started');
      expect(notification?.deliveryStatus).toBe('sent');
      expect(notification?.recipient).toBe(applicant.email);
    });

    // --- Step 5: the customer sees the start date and the ETA --------------
    await test.step('the tracking page reports the started work and the ETA', async () => {
      await page.context().clearCookies();
      await loginPage.login(SEEDED_CUSTOMER.email, password);
      await page.goto(`/track?code=${code}`);

      await expect(page.getByText('Work Started').first()).toBeVisible();
      await expect(page.getByText('Estimated Completion').first()).toBeVisible();
      await expect(page.getByText('Will be shared after review')).toHaveCount(0);
      await expect(page.getByText('Not started yet')).toHaveCount(0);
    });
  });
});
