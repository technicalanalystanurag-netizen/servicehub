import { expect, test } from './fixtures';
import { readQaBookingState } from './helpers/qa-database';
import { SEEDED_CUSTOMER, sampleImageUpload, sampleUpload, tomorrow, uniqueEmail, uniquePhone } from './helpers/test-data';

test.setTimeout(180_000);

test('verified customer submits a service request with a document and tracks it @smoke', async ({
  page,
  catalogPage,
  applyPage,
  trackPage,
  loginPage,
}) => {
  await loginPage.login(SEEDED_CUSTOMER.email, SEEDED_CUSTOMER.password);
  const applicant = {
    name: 'E2E Test Applicant',
    phone: uniquePhone(),
    email: uniqueEmail('booking'),
    date: tomorrow(),
    time: '10:30',
    notes: 'Created by the Playwright E2E suite.',
  };

  await test.step('open the catalog and start an application', async () => {
    await catalogPage.goto();
    await expect(catalogPage.catalog).toBeVisible();
    await catalogPage.openFirstService();
    await expect(page.getByRole('heading', { name: /^Request / }).first()).toBeVisible();
  });

  await test.step('fill applicant details and upload a document', async () => {
    await applyPage.fillApplicant(applicant);
    await applyPage.uploadDocument('other', sampleUpload());
    await applyPage.uploadDocument('photo', sampleImageUpload());
  });

  let code = '';

  await test.step('submit and land on the tracking page', async () => {
    await applyPage.submit();
    code = trackPage.codeFromUrl();
    expect(code).toMatch(/\S+/);
    await expect(page.getByText(`Your Digital Cafe service request was received. No application has been filed with an official portal. Tracking code: ${code}`)).toBeVisible();
    await trackPage.expectBookingVisible(code);
    await expect(trackPage.statusHeading).toBeVisible();
  });

  await test.step('the saved booking survives a reload', async () => {
    await page.reload();
    await trackPage.expectBookingVisible(code);
    await expect(page.getByRole('heading', { name: 'Documents Received' })).toBeVisible();
    await expect(page.getByText('Other Document').first()).toBeVisible();
    await expect(page.getByText('Passport Size Photo').first()).toBeVisible();

    const savedBooking = readQaBookingState(code);
    expect(savedBooking).toMatchObject({
      isTest: true,
      documentCount: 2,
      testDocuments: 2,
      markedDocuments: 2,
      encryptedDocuments: 2,
      qaNotifications: 1,
    });
  });

  await test.step('the tracking code works from the public track page', async () => {
    await page.goto('/track');
    await trackPage.searchByCode(code);
    await trackPage.expectBookingVisible(code);
    await expect(page.getByRole('heading', { name: 'Application Status' })).toBeVisible();
    await expect(page.getByText('Service Request Received')).toBeVisible();
    await expect(page.getByText('This status does not confirm an official portal submission.')).toBeVisible();
  });
});

test('application form blocks submission when required fields are empty', async ({
  page,
  catalogPage,
  applyPage,
  loginPage,
}) => {
  await loginPage.login(SEEDED_CUSTOMER.email, SEEDED_CUSTOMER.password);
  await catalogPage.goto();
  await catalogPage.openFirstService();

  await applyPage.submitButton.click();

  await expect(page).toHaveURL(/\/services\/[^/]+\/apply$/);
  const nameField = page.locator('[name="customer_name"]');
  await expect(nameField).toBeVisible();
  expect(await nameField.evaluate((el: HTMLInputElement) => el.validity.valid)).toBe(false);
});

test('all requested service forms accept synthetic requests through the UI', async ({
  page,
  catalogPage,
  applyPage,
  trackPage,
  loginPage,
}) => {
  await loginPage.login(SEEDED_CUSTOMER.email, SEEDED_CUSTOMER.password);
  const services = [
    { slug: 'qa-pan-card', name: 'PAN Card Assistance' },
    { slug: 'qa-voter-id', name: 'Voter ID Assistance' },
    { slug: 'qa-income-certificate', name: 'Income Certificate Assistance' },
    { slug: 'qa-caste-certificate', name: 'Caste Certificate Assistance' },
    { slug: 'qa-passport-assistance', name: 'Passport Assistance' },
    { slug: 'qa-up-exam-form', name: 'UP Exam Form Assistance' },
    { slug: 'qa-resume-creation', name: 'Resume Creation' },
  ];

  for (const [index, service] of services.entries()) {
    await test.step(`submit ${service.name} through its service page`, async () => {
      await catalogPage.goto();
      await page.getByRole('searchbox', { name: 'Search available services' }).fill(service.name);
      await page.getByRole('button', { name: 'Search' }).click();

      const card = page.locator('article').filter({ hasText: service.name }).first();
      await expect(card).toBeVisible();
      await card.getByRole('link', { name: 'View service details' }).click();
      await expect(page).toHaveURL(new RegExp(`/services/${service.slug}$`));
      await page.getByRole('link', { name: 'Request service' }).click();

      await applyPage.fillApplicant({
        name: `QA Browser Applicant ${String(index + 1).padStart(2, '0')}`,
        phone: uniquePhone(),
        email: uniqueEmail('service'),
        date: tomorrow(),
        time: '10:30',
        notes: 'QA TEST DATA — do not submit to an official portal.',
      });

      await applyPage.submit();
      const code = trackPage.codeFromUrl();
      await trackPage.expectBookingVisible(code);

      const savedBooking = readQaBookingState(code);
      expect(savedBooking).toMatchObject({
        isTest: true,
        documentCount: 0,
        testDocuments: 0,
        markedDocuments: 0,
        encryptedDocuments: 0,
        qaNotifications: 1,
      });
    });
  }
});
