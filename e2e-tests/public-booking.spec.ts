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
    workDescription: 'E2E synthetic request for the digital cafe desk.',
    otherWork: 'No additional work requested.',
  };

  await test.step('open the catalog and start an application', async () => {
    await catalogPage.goto();
    await expect(catalogPage.catalog).toBeVisible();
    await catalogPage.openFirstService();
    // The apply page is identified by its form, not by the wording of its
    // heading: the page header now names the service itself, so the heading
    // copy changes with every catalogue redesign.
    await expect(page.locator('#application-form')).toBeVisible();
    await expect(page.locator('#application-form input[name="customer_name"]')).toBeVisible();
  });

  // The upload slots follow the service's published document checklist, so
  // the labels are read from the form rather than hard-coded here.
  let checklistLabels: string[] = [];

  await test.step('fill applicant details and upload the checklist documents', async () => {
    await applyPage.fillApplicant(applicant);
    checklistLabels = await applyPage.readChecklistLabels();
    expect(checklistLabels.length).toBeGreaterThan(1);
    await applyPage.uploadChecklistDocument(0, sampleUpload());
    await applyPage.uploadChecklistDocument(1, sampleImageUpload());
  });

  let code = '';

  await test.step('submit and land on the tracking page', async () => {
    await applyPage.submit();
    code = trackPage.codeFromUrl();
    expect(code).toMatch(/\S+/);
    // The success copy is owned by the controller and its wording changes with
    // the flow, so the assertion pins the two facts that matter: the request
    // was received, and the flash carries the tracking code that was issued.
    const successFlash = page.getByText(/Your service request was received\./).first();
    await expect(successFlash).toBeVisible();
    await expect(successFlash).toContainText(code);
    await trackPage.expectBookingVisible(code);
    await expect(trackPage.statusHeading).toBeVisible();
  });

  await test.step('the saved booking survives a reload', async () => {
    await page.reload();
    await trackPage.expectBookingVisible(code);
    await expect(page.getByRole('heading', { name: 'Documents Received' })).toBeVisible();
    // The stored document keeps the checklist label the customer saw.
    for (const label of checklistLabels.slice(0, 2)) {
      await expect(page.getByText(label).first()).toBeVisible();
    }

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

/**
 * The service forms that must accept a synthetic request through the UI.
 */
const requestedServices = [
  { slug: 'qa-pan-card', name: 'PAN Card Assistance' },
  { slug: 'qa-voter-id', name: 'Voter ID Assistance' },
  { slug: 'qa-income-certificate', name: 'Income Certificate Assistance' },
  { slug: 'qa-caste-certificate', name: 'Caste Certificate Assistance' },
  { slug: 'qa-passport-assistance', name: 'Passport Assistance' },
  { slug: 'qa-up-exam-form', name: 'UP Exam Form Assistance' },
  { slug: 'qa-resume-creation', name: 'Resume Creation' },
];

/**
 * Every service form is exercised in its own test.
 *
 * A single flow needs four page loads (catalog search -> service page ->
 * apply form -> submit -> tracking page) and the cold PHP development server
 * answers each of them in 2-5 seconds. Walking all seven forms inside one
 * test therefore needed several minutes, and a single slow form could then
 * consume the whole budget and fail the other six with a timeout that says
 * nothing about the form that actually broke. One test per form keeps every
 * budget independent and makes a failure point at the service that failed.
 */
for (const [index, service] of requestedServices.entries()) {
  test(`${service.name} accepts a synthetic request through the UI`, async ({
    page,
    catalogPage,
    applyPage,
    trackPage,
    loginPage,
  }) => {
    // The suite resets the disposable runtime's rate-limiter counters before
    // every test (see e2e-tests/fixtures.ts). Laravel keys authenticated
    // throttles by user id, so the apply-form visit, the submit and the
    // tracking lookup share one counter with a limit of five per minute; the
    // reset keeps this flow below that limit without touching production
    // behaviour.
    test.setTimeout(300_000);

    await loginPage.login(SEEDED_CUSTOMER.email, SEEDED_CUSTOMER.password);

    await catalogPage.goto();
    await page.getByRole('searchbox', { name: 'Search available services' }).fill(service.name);
    await page.getByRole('button', { name: 'Search' }).click();

    // The catalog card is identified by its route, not by its copy: the CTA
    // copy changes with the pricing mode ("Apply Now", "Request a Quote",
    // "Ask About Availability"), and the service name also appears in the
    // description of other services, so a text filter alone can pick the
    // wrong card.
    const detailsLink = page.locator(`a[href$="/services/${service.slug}"]`).first();
    const card = page.locator('article')
      .filter({ has: page.locator(`a[href$="/services/${service.slug}"]`) })
      .first();
    await expect(card).toContainText(service.name);

    await detailsLink.click();
    await expect(page).toHaveURL(new RegExp(`/services/${service.slug}$`));

    // The service page CTA is selected by its route for the same reason.
    await page.locator(`a[href$="/services/${service.slug}/apply"]`).first().click();
    await expect(page).toHaveURL(new RegExp(`/services/${service.slug}/apply$`));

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
