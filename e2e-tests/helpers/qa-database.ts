import { spawnSync } from 'node:child_process';

import { requireQaLifecycleTrackingCode } from '../support/fixture-pin.mjs';

export interface QaBookingState {
  isTest: boolean;
  status: string;
  paymentStatus: string;
  documentCount: number;
  testDocuments: number;
  markedDocuments: number;
  /** Documents stored on the documents_encrypted disk that decrypt correctly. */
  encryptedDocuments: number;
  /**
   * Documents stored on the documents_encrypted disk whose payload is not
   * encrypted (for example the generated payment receipt).
   */
  plaintextDocuments: number;
  /** Documents stored on another disk than the encrypted document disk. */
  otherDiskDocuments: number;
  qaNotifications: number;
}

/**
 * The QA lifecycle fixture the full-lifecycle suite walks end to end.
 *
 * Only bookings tagged `is_test` are eligible and the selection is ordered by
 * tracking code, so the chosen fixture never depends on how many rows the
 * operator task list happens to render or on their creation order.
 */
export interface QaLifecycleFixture {
  bookingId: number;
  trackingCode: string;
  customerEmail: string;
  /**
   * The approved Digital Cafe charge of the fixture's service.
   *
   * A fixed-price service may not be re-priced by a quotation, so the suite
   * has to quote the catalogue amount instead of a hard-coded one.
   */
  cafeServiceCharge: string;
}

export interface QaSettlementCandidate {
  bookingId: number;
  trackingCode: string;
}

function runQaPhp(script: string, failureMessage: string, extraEnv: Record<string, string> = {}): string {
  const result = spawnSync('php', ['-r', script], {
    cwd: process.cwd(),
    env: { ...process.env, ...extraEnv },
    encoding: 'utf8',
  });

  if (result.error) {
    throw result.error;
  }
  if (result.status !== 0) {
    throw new Error(`${failureMessage}: ${result.stderr || result.stdout}`);
  }

  return result.stdout.trim();
}

export function readQaBookingState(trackingCode: string): QaBookingState {
  const php = [
    'require "vendor/autoload.php";',
    '$app = require "bootstrap/app.php";',
    '$app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
    '$booking = \\App\\Models\\Booking::query()->with("documents")->where("tracking_code", getenv("QA_CHECK_TRACKING_CODE"))->firstOrFail();',
    '$documents = $booking->documents;',
    // Classify every document by where it is stored and whether its payload is
    // actually encrypted. A document that lives on the encrypted disk but does
    // not decrypt is reported instead of aborting the whole read, so a single
    // unencrypted artefact cannot hide the rest of the booking state.
    '$stats = ["encrypted" => 0, "plaintext" => 0, "other" => 0];',
    '$disk = \\Illuminate\\Support\\Facades\\Storage::disk("documents_encrypted");',
    '$documents->each(function ($document) use (&$stats, $disk) {',
    '  $path = (string) $document->file_path;',
    '  if ($path === "" || ! $disk->exists($path)) {',
    '    $stats["other"] += 1;',
    '    return;',
    '  }',
    '  $stored = $disk->get($path);',
    '  try {',
    '    $plain = \\Illuminate\\Support\\Facades\\Crypt::decryptString($stored);',
    '  } catch (\\Throwable $error) {',
    '    $stats["plaintext"] += 1;',
    '    return;',
    '  }',
    '  if ($plain !== $stored && strlen($plain) === (int) $document->file_size) {',
    '    $stats["encrypted"] += 1;',
    '  } else {',
    '    $stats["plaintext"] += 1;',
    '  }',
    '});',
    'echo json_encode([',
    '  "isTest" => (bool) $booking->is_test,',
    '  "status" => (string) $booking->status,',
    '  "paymentStatus" => (string) $booking->payment_status,',
    '  "documentCount" => $documents->count(),',
    '  "testDocuments" => $documents->where("is_test", true)->count(),',
    '  "markedDocuments" => $documents->filter(fn ($document) => str_contains($document->original_name, "QA TEST DOCUMENT"))->count(),',
    '  "encryptedDocuments" => $stats["encrypted"],',
    '  "plaintextDocuments" => $stats["plaintext"],',
    '  "otherDiskDocuments" => $stats["other"],',
    '  "qaNotifications" => \\App\\Models\\NotificationLog::query()->where("booking_id", $booking->id)->where("is_test", true)->count(),',
    '], JSON_THROW_ON_ERROR);',
  ].join(' ');

  const stdout = runQaPhp(php, 'Could not verify the isolated QA booking', {
    QA_CHECK_TRACKING_CODE: trackingCode,
  });

  return JSON.parse(stdout) as QaBookingState;
}

/**
 * Resolves the one pinned QA booking the lifecycle suite must use.
 *
 * The tracking code is supplied explicitly by the harness. The lifecycle run
 * never falls back to "the first eligible row", so a changed or previously
 * consumed fixture fails the run instead of silently mutating another
 * booking.
 */
export function findQaLifecycleFixture(): QaLifecycleFixture {
  const trackingCode = requireQaLifecycleTrackingCode(process.env.E2E_QA_TRACKING_CODE);
  const php = [
    'require "vendor/autoload.php";',
    '$app = require "bootstrap/app.php";',
    '$app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
    '$trackingCode = getenv("E2E_QA_TRACKING_CODE");',
    'if (! is_string($trackingCode) || $trackingCode === "") {',
    '  fwrite(STDERR, "E2E_QA_TRACKING_CODE is required.");',
    '  exit(1);',
    '}',
    '$booking = \\App\\Models\\Booking::query()',
    '  ->where("is_test", true)',
    '  ->where("tracking_code", $trackingCode)',
    '  ->where("status", "pending")',
    '  ->whereNotNull("user_id")',
    '  ->whereDoesntHave("operatorAssignments")',
    '  ->first();',
    'if ($booking === null) {',
    '  fwrite(STDERR, "The pinned QA lifecycle fixture is unavailable: {$trackingCode}");',
    '  exit(1);',
    '}',
    'echo json_encode([',
    '  "bookingId" => (int) $booking->id,',
    '  "trackingCode" => (string) $booking->tracking_code,',
    '  "customerEmail" => (string) ($booking->customer_email ?? $booking->user?->email),',
    '  "cafeServiceCharge" => number_format((float) ($booking->service?->cafe_service_charge ?? 0), 2, ".", ""),',
    '], JSON_THROW_ON_ERROR);',
  ].join(' ');

  const stdout = runQaPhp(php, `Could not resolve the pinned QA lifecycle fixture ${trackingCode}`, {
    E2E_QA_TRACKING_CODE: trackingCode,
  });
  const fixture = JSON.parse(stdout) as QaLifecycleFixture;

  if (
    fixture.trackingCode !== trackingCode
    || !fixture.customerEmail
    || !Number.isInteger(fixture.bookingId)
    || !fixture.cafeServiceCharge
    || Number(fixture.cafeServiceCharge) <= 0
  ) {
    throw new Error(`The QA lifecycle fixture is incomplete or does not match the pin: ${stdout}`);
  }

  return fixture;
}

/**
 * Lists the bookings a settlement batch would sweep in for an operator.
 *
 * This mirrors the eligibility rule in `SettlementController::calculate` so
 * the lifecycle suite can refuse to calculate a batch that would settle
 * bookings it did not walk. The production endpoint has no booking filter, so
 * this guard is the only way to keep the suite from mutating unrelated rows.
 */
export function listSettlementEligibleBookings(operatorEmail: string): QaSettlementCandidate[] {
  const php = [
    'require "vendor/autoload.php";',
    '$app = require "bootstrap/app.php";',
    '$app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
    '$operator = \\App\\Models\\Operator::query()->where("email", getenv("QA_OPERATOR_EMAIL"))->first();',
    'if ($operator === null) {',
    '  fwrite(STDERR, "The QA operator account does not exist.");',
    '  exit(1);',
    '}',
    '$bookings = \\App\\Models\\Booking::query()',
    '  ->whereHas("operatorAssignments", function ($query) use ($operator) {',
    '    $query->where("operator_id", $operator->id)->where("status", "completed");',
    '  })',
    '  ->where("payment_status", "paid")',
    '  ->where("status", "completed")',
    '  ->whereDoesntHave("settlementItems")',
    '  ->orderBy("tracking_code")',
    '  ->get();',
    'echo json_encode($bookings->map(fn ($booking) => [',
    '  "bookingId" => (int) $booking->id,',
    '  "trackingCode" => (string) $booking->tracking_code,',
    '])->all(), JSON_THROW_ON_ERROR);',
  ].join(' ');

  const stdout = runQaPhp(php, 'Could not list settlement-eligible QA bookings', {
    QA_OPERATOR_EMAIL: operatorEmail,
  });

  return JSON.parse(stdout) as QaSettlementCandidate[];
}

/**
 * The work-started notification the desk sent for one tracked request.
 *
 * The apply flow ends with the admin starting the work, which must e-mail the
 * customer. The QA runtime keeps mail in memory, so the durable proof that the
 * notification was produced is the notification log row, not the mailbox.
 */
export interface QaWorkStartedNotification {
  eventType: string;
  deliveryStatus: string;
  recipient: string;
  errorDetails: string | null;
}

export function readQaWorkStartedNotification(trackingCode: string): QaWorkStartedNotification | null {
  const php = [
    'require "vendor/autoload.php";',
    '$app = require "bootstrap/app.php";',
    '$app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
    '$booking = \\App\\Models\\Booking::query()->where("tracking_code", getenv("QA_CHECK_TRACKING_CODE"))->first();',
    'if ($booking === null) { echo "null"; exit(0); }',
    '$log = \\App\\Models\\NotificationLog::query()',
    '  ->where("booking_id", $booking->id)',
    '  ->where("event_type", "booking_work_started")',
    '  ->latest("id")',
    '  ->first();',
    'if ($log === null) { echo "null"; exit(0); }',
    'echo json_encode([',
    '  "eventType" => (string) $log->event_type,',
    '  "deliveryStatus" => (string) $log->delivery_status,',
    '  "recipient" => (string) $log->recipient,',
    '  "errorDetails" => $log->error_details === null ? null : (string) $log->error_details,',
    '], JSON_THROW_ON_ERROR);',
  ].join(' ');

  const stdout = runQaPhp(php, 'Could not read the QA work-started notification', {
    QA_CHECK_TRACKING_CODE: trackingCode,
  });

  return stdout === 'null' ? null : (JSON.parse(stdout) as QaWorkStartedNotification);
}

/**
 * Clears the disposable QA runtime's rate-limiter counters.
 *
 * Laravel keys authenticated route throttles by user id alone
 * (`ThrottleRequests::resolveRequestSignature`), so the GET apply form
 * (`throttle:20,1`) and the POST submit (`throttle:5,1`) share one counter,
 * and the application's `RateLimitPublicEndpoints` middleware keys anonymous
 * requests such as login by IP. A suite that walks several flows inside one
 * minute therefore trips production anti-abuse limits that have nothing to do
 * with the behaviour under test.
 *
 * The reset is verified, never assumed. A silent no-op (wrong database, missing
 * cache table, a cache key shape that no longer matches) would leave the shared
 * counter in place and resurface later as an HTTP 429 inside an unrelated
 * test, which is indistinguishable from a real product defect. When the
 * counters cannot be proven clean the helper throws instead.
 */
export function resetQaRateLimiters(): void {
  const php = [
    'require "vendor/autoload.php";',
    '$app = require "bootstrap/app.php";',
    '$app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();',
    // The reset must run against the very database the disposable server uses.
    '$normalize = function ($path) { return strtolower(str_replace("\\\\", "/", (string) $path)); };',
    '$expected = (string) getenv("DB_DATABASE");',
    '$actual = (string) \\Illuminate\\Support\\Facades\\DB::connection()->getDatabaseName();',
    'if ($expected !== "" && $actual !== "" && $normalize($expected) !== $normalize($actual)) {',
    '  throw new \\RuntimeException("The rate-limiter reset connected to [" . $actual . "] instead of the disposable database [" . $expected . "].");',
    '}',
    'if (! \\Illuminate\\Support\\Facades\\Schema::hasTable("cache")) {',
    '  throw new \\RuntimeException("The QA runtime has no cache table, so the rate-limiter state cannot be reset.");',
    '}',
    '$limiter = app(\\Illuminate\\Cache\\RateLimiter::class);',
    '$prefix = (string) config("cache.prefix");',
    // The cache store prefixes every key, so the discovery below only finds
    // the counters when it uses the very prefix the server writes with. A
    // mismatch would empty the discovery, delete nothing and still report a
    // clean reset, so it is rejected up front.
    '$expectedPrefix = (string) getenv("CACHE_PREFIX");',
    'if ($expectedPrefix !== "" && $prefix !== $expectedPrefix) {',
    '  throw new \\RuntimeException("The rate-limiter reset uses the cache prefix [" . $prefix . "] but the QA server uses [" . $expectedPrefix . "].");',
    '}',
    '$rows = \\Illuminate\\Support\\Facades\\DB::table("cache")->pluck("key")->all();',
    // The cache store prefixes every key, so the unprefixed key is compared.
    '$unprefix = function ($rawKey) use ($prefix) {',
    '  $rawKey = (string) $rawKey;',
    '  return ($prefix !== "" && str_starts_with($rawKey, $prefix)) ? substr($rawKey, strlen($prefix)) : $rawKey;',
    '};',
    /*
     * A rate-limiter counter is any cache entry the framework limiter reports
     * attempts for. The shape of the key does not matter: the route throttle
     * stores it under sha1(signature) and the application middleware stores it
     * under a "ratelimit:" key, so both are discovered through the limiter
     * itself instead of a guessed key pattern.
     */
    '$attemptsFor = function ($key) use ($limiter) {',
    '  $value = $limiter->attempts($key);',
    '  if (is_int($value)) { return $value; }',
    '  return is_string($value) && preg_match("/^\\d+$/", $value) === 1 ? (int) $value : 0;',
    '};',
    '$counters = [];',
    'foreach ($rows as $rawKey) {',
    '  $rawKey = (string) $rawKey;',
    '  $key = $unprefix($rawKey);',
    '  if (str_ends_with($key, ":timer")) { continue; }',
    '  $attempts = max($attemptsFor($rawKey), $attemptsFor($key));',
    '  if ($attempts > 0) { $counters[$rawKey] = $attempts; }',
    '}',
    // Delete the counters together with the timer that keeps their window open.
    '$deleted = [];',
    'foreach ($counters as $rawKey => $attempts) {',
    '  $deleted[] = $rawKey;',
    '  foreach ($rows as $candidate) {',
    '    if ((string) $candidate === $rawKey . ":timer") { $deleted[] = (string) $candidate; }',
    '  }',
    '}',
    '$deleted = array_values(array_unique($deleted));',
    'foreach (array_chunk($deleted, 200) as $chunk) {',
    '  \\Illuminate\\Support\\Facades\\DB::table("cache")->whereIn("key", $chunk)->delete();',
    '}',
    // Verify through the framework limiter: no counter may survive the reset.
    '$remaining = [];',
    'foreach (\\Illuminate\\Support\\Facades\\DB::table("cache")->pluck("key")->all() as $rawKey) {',
    '  $rawKey = (string) $rawKey;',
    '  $key = $unprefix($rawKey);',
    '  if (str_ends_with($key, ":timer")) { continue; }',
    '  $attempts = max($attemptsFor($rawKey), $attemptsFor($key));',
    '  if ($attempts > 0) { $remaining[] = $rawKey . "=" . $attempts; }',
    '}',
    'if ($remaining) {',
    '  throw new \\RuntimeException("The QA rate-limit counters could not be reset: " . implode(", ", $remaining));',
    '}',
    'echo "QA_RATE_RESET:" . json_encode([',
    '  "prefix" => $prefix,',
    '  "cacheRows" => count($rows),',
    '  "countersCleared" => $counters,',
    '  "rowsDeleted" => count($deleted),',
    '  "cacheKeys" => array_map(function ($rawKey) use ($unprefix) { return $unprefix($rawKey); }, $rows),',
    '], JSON_THROW_ON_ERROR);',
  ].join(' ');

  const report = runQaPhp(php, 'Could not reset the QA rate-limit counters');
  const marker = 'QA_RATE_RESET:';
  const at = report.lastIndexOf(marker);
  const payload = at >= 0 ? report.slice(at + marker.length) : report;

  // The reset is observable: a run that silently stops clearing the counters
  // shows up here as a counter that is still live when the next test starts.
  console.log('[qa-rate-reset] ' + payload);
}
