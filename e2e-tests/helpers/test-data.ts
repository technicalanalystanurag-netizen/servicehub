let sequence = 0;

/** Unroutable synthetic values; QA disables all outbound phone notifications. */
export function uniquePhone(): string {
  sequence += 1;
  return `000000${String(sequence).padStart(4, '0')}`;
}

/** Reserved .test domain; the QA mail transport is in-memory only. */
export function uniqueEmail(prefix = 'e2e'): string {
  sequence += 1;
  const runId = process.env.QA_RUN_ID ?? 'local';
  return `${prefix}-${runId}-${String(sequence).padStart(4, '0')}@example.test`;
}

/** yyyy-mm-dd, tomorrow, so `after_or_equal:today` always passes. */
export function tomorrow(): string {
  const date = new Date();
  date.setDate(date.getDate() + 1);
  return date.toISOString().slice(0, 10);
}

export function sampleUpload(): { name: string; mimeType: string; buffer: Buffer } {
  const content = [
    '%PDF-1.4',
    '% QA TEST DOCUMENT - NOT VALID FOR GOVERNMENT USE',
    '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
    '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj',
    '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 300 80] /Contents 4 0 R >> endobj',
    '4 0 obj << /Length 76 >> stream',
    'BT /F1 10 Tf 10 40 Td (QA TEST DOCUMENT - NOT VALID FOR GOVERNMENT USE) Tj ET',
    'endstream endobj',
    'trailer << /Root 1 0 R >>',
    '%%EOF',
  ].join('\n');

  return {
    name: 'QA TEST DOCUMENT - NOT VALID FOR GOVERNMENT USE.pdf',
    mimeType: 'application/pdf',
    buffer: Buffer.from(content),
  };
}

export function sampleImageUpload(): { name: string; mimeType: string; buffer: Buffer } {
  return {
    name: 'QA TEST DOCUMENT - NOT VALID FOR GOVERNMENT USE.png',
    mimeType: 'image/png',
    buffer: Buffer.from(
      'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=',
      'base64',
    ),
  };
}

/** Seeded by QaDemoDataSeeder; all credentials are local QA-only values. */
export const SEEDED_CUSTOMER = {
  email: process.env.QA_DEMO_CUSTOMER_EMAIL ?? 'qa.customer01@example.test',
  password: process.env.QA_DEMO_PASSWORD ?? '',
};
