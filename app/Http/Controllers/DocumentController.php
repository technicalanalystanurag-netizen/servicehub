<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\DocumentReplacement;
use App\Models\OperatorBooking;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller implements HasMiddleware
{
    public function __construct(
        protected DocumentService $documentService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('signed', only: ['download', 'stream']),
            new Middleware('throttle:60,1', only: ['download', 'stream']),
        ];
    }

    /**
     * Download a document via signed URL (forces download).
     *
     * @return StreamedResponse
     */
    public function download(Request $request, string $encrypted_path)
    {
        // Verify the signed URL hasn't been tampered with
        if (! $request->hasValidSignature()) {
            abort(403, 'Invalid or expired document link');
        }

        if ($this->isSignatureRevoked($request)) {
            abort(403, 'This document link has been revoked');
        }

        // Additional authorization: check if user has access to this document
        if (! $this->authorizeDocumentAccess($request, $encrypted_path)) {
            abort(403, 'Unauthorized to access this document');
        }

        Log::info('Document download requested', [
            'path' => $encrypted_path,
            'user_id' => auth()->id() ?? 'guest',
            'ip' => $request->ip(),
        ]);

        return $this->documentService->downloadDecrypted($encrypted_path);
    }

    /**
     * Stream a document inline (for PDF preview, images).
     *
     * @return Response
     */
    public function stream(Request $request, string $encrypted_path)
    {
        if (! $request->hasValidSignature()) {
            abort(403, 'Invalid or expired document link');
        }

        if ($this->isSignatureRevoked($request)) {
            abort(403, 'This document link has been revoked');
        }

        if (! $this->authorizeDocumentAccess($request, $encrypted_path)) {
            abort(403, 'Unauthorized to access this document');
        }

        Log::info('Document stream requested', [
            'path' => $encrypted_path,
            'user_id' => auth()->id() ?? 'guest',
            'ip' => $request->ip(),
        ]);

        return $this->documentService->streamDecrypted($encrypted_path);
    }

    /**
     * Generate a new signed URL for a document (for API consumers).
     *
     * @return JsonResponse
     */
    public function generateSignedUrl(Request $request)
    {
        $request->validate([
            'encrypted_path' => ['required', 'string'],
            'ttl_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'], // max 24 hours
            'action' => ['nullable', 'string', 'in:download,stream'],
        ]);

        $encryptedPath = $request->input('encrypted_path');
        $ttlMinutes = $request->input('ttl_minutes', 15);
        $action = $request->input('action', 'download');

        // Verify user has access to this document
        if (! $this->authorizeDocumentAccess($request, $encryptedPath)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $route = $action === 'stream' ? 'documents.stream' : 'documents.download';
        $expiresAt = now()->addMinutes($ttlMinutes);
        $url = URL::temporarySignedRoute($route, $expiresAt, [
            'encrypted_path' => $encryptedPath,
        ]);

        return response()->json([
            'signed_url' => $url,
            'expires_at' => $expiresAt->toISOString(),
            'action' => $action,
        ]);
    }

    /**
     * Revoke a signed URL (invalidate by rotating APP_KEY not practical;
     * instead we track revoked signatures in cache/database).
     *
     * The supplied signature must genuinely belong to the document being
     * revoked. Accepting an arbitrary signature would report a successful
     * revocation that never happened and would let a caller poison the
     * revocation cache with unrelated keys.
     *
     * @return JsonResponse
     */
    public function revokeSignedUrl(Request $request)
    {
        $validated = $request->validate([
            'encrypted_path' => ['required', 'string', 'max:1024'],
            'signature' => ['required', 'string', 'max:512'],
            'expires' => ['required', 'integer', 'min:1'],
        ]);

        $encryptedPath = $validated['encrypted_path'];
        $signature = $validated['signature'];
        $expires = (int) $validated['expires'];

        if (! $this->authorizeDocumentAccess($request, $encryptedPath)) {
            return response()->json(['success' => false, 'error' => 'Unauthorized'], 403);
        }

        if (! $this->signatureBelongsToDocument($encryptedPath, $signature, $expires)) {
            return response()->json([
                'success' => false,
                'error' => 'The supplied signature is not valid for this document.',
            ], 422);
        }

        // Store revoked signature in cache with TTL matching max signature lifetime
        cache()->put(
            "revoked_document_signature:{$signature}",
            true,
            now()->addHours(24)
        );

        return response()->json([
            'success' => true,
            'message' => 'Signed URL revoked',
        ]);
    }

    /**
     * Determine whether the signature was issued for this document path.
     *
     * The signature is re-derived with Laravel's own signing routine for both
     * document routes, so only a signature that the application actually
     * issued for this path can be revoked.
     */
    protected function signatureBelongsToDocument(string $encryptedPath, string $signature, int $expires): bool
    {
        $expiry = Carbon::createFromTimestamp($expires);

        foreach (['documents.download', 'documents.stream'] as $routeName) {
            try {
                $expectedUrl = URL::temporarySignedRoute($routeName, $expiry, [
                    'encrypted_path' => $encryptedPath,
                ]);
            } catch (\Throwable) {
                continue;
            }

            parse_str((string) parse_url($expectedUrl, PHP_URL_QUERY), $query);

            $expectedSignature = (string) ($query['signature'] ?? '');

            if ($expectedSignature !== '' && hash_equals($expectedSignature, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the signature on the current request was revoked.
     */
    protected function isSignatureRevoked(Request $request): bool
    {
        $signature = (string) $request->query('signature', '');

        if ($signature === '') {
            return false;
        }

        return cache()->has("revoked_document_signature:{$signature}");
    }

    /**
     * Check if the current user has access to the document.
     *
     * Access rules:
     * - Authenticated user who owns the booking
     * - Operator assigned to the booking
     * - Admin user
     */
    protected function authorizeDocumentAccess(Request $request, string $encryptedPath): bool
    {
        $document = BookingDocument::query()
            ->where('file_path', $encryptedPath)
            ->first();

        $replacement = null;

        if (! $document) {
            $replacement = DocumentReplacement::query()
                ->where('encrypted_path', $encryptedPath)
                ->first();
        }

        if (! $document && ! $replacement) {
            return false;
        }

        $bookingId = ($document ?? $replacement)->booking_id;
        $booking = Booking::find($bookingId);

        if (! $booking) {
            return false;
        }

        // Admin has full access to registered documents.
        if ($request->user()?->isAdmin()) {
            return true;
        }

        // Authenticated customer access is limited to their own booking.
        if ($request->user() && $booking->user_id === $request->user()->id) {
            return true;
        }

        // Operator access is limited to a live booking assignment. A closed
        // assignment (rejected, completed) must not keep granting access to
        // the booking's identity documents.
        if (session('operator_id')) {
            $assignment = OperatorBooking::query()
                ->live()
                ->where('booking_id', $booking->id)
                ->where('operator_id', session('operator_id'))
                ->first();

            if ($assignment) {
                return true;
            }
        }

        // Provider access is limited to the provider assigned to the booking.
        if ($request->user('provider') && $booking->provider_id === $request->user('provider')->id) {
            return true;
        }

        // A guest is never authorised. The public tracking code is routinely
        // shared over chat apps and appears in browser history and proxy
        // logs, so it must not open identity documents for anyone who holds
        // a forwarded link.
        return false;
    }
}
