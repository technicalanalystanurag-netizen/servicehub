import { spawnSync } from 'node:child_process';

export interface QaBookingState {
  isTest: boolean;
  documentCount: number;
  testDocuments: number;
  markedDocuments: number;
  encryptedDocuments: number;
  qaNotifications: number;
}

export function readQaBookingState(trackingCode: string): QaBookingState {
  const php = [
    'require "vendor/autoload.php";',
    '$app = require "bootstrap/app.php";',
    '$app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
    '$booking = \\App\\Models\\Booking::query()->with("documents")->where("tracking_code", getenv("QA_CHECK_TRACKING_CODE"))->firstOrFail();',
    '$documents = $booking->documents;',
    '$encrypted = $documents->filter(function ($document) {',
    '  $stored = \\Illuminate\\Support\\Facades\\Storage::disk("documents_encrypted")->get($document->file_path);',
    '  $plain = \\Illuminate\\Support\\Facades\\Crypt::decryptString($stored);',
    '  return $plain !== $stored && strlen($plain) === (int) $document->file_size;',
    '})->count();',
    'echo json_encode([',
    '  "isTest" => (bool) $booking->is_test,',
    '  "documentCount" => $documents->count(),',
    '  "testDocuments" => $documents->where("is_test", true)->count(),',
    '  "markedDocuments" => $documents->filter(fn ($document) => str_contains($document->original_name, "QA TEST DOCUMENT"))->count(),',
    '  "encryptedDocuments" => $encrypted,',
    '  "qaNotifications" => \\App\\Models\\NotificationLog::query()->where("booking_id", $booking->id)->where("is_test", true)->count(),',
    '], JSON_THROW_ON_ERROR);',
  ].join(' ');

  const result = spawnSync('php', ['-r', php], {
    cwd: process.cwd(),
    env: { ...process.env, QA_CHECK_TRACKING_CODE: trackingCode },
    encoding: 'utf8',
  });

  if (result.error) {
    throw result.error;
  }
  if (result.status !== 0) {
    throw new Error(`Could not verify the isolated QA booking: ${result.stderr || result.stdout}`);
  }

  return JSON.parse(result.stdout.trim()) as QaBookingState;
}
