<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\OperatorBooking;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
     * @return BinaryFileResponse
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
        if (! $this->authorizeDocumentAccess(request(), $encryptedPath)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $route = $action === 'stream' ? 'documents.stream' : 'documents.download';
        $url = URL::temporarySignedRoute($route, now()->addMinutes($request->input('ttl_minutes', 15)), [
            'encrypted_path' => $encryptedPath,
        ]);

        return response()->json([
            'signed_url' => $url,
            'expires_at' => now()->addMinutes($ttlMinutes)->toISOString(),
            'action' => $action,
        ]);
    }

    /**
     * Revoke a signed URL (invalidate by rotating APP_KEY not practical;
     * instead we track revoked signatures in cache/database).
     *
     * @return JsonResponse
     */
    public function revokeSignedUrl(Request $request)
    {
        $request->validate([
            'encrypted_path' => ['required', 'string'],
            'signature' => ['required', 'string'],
        ]);

        $encryptedPath = $request->input('encrypted_path');

        if (! $this->authorizeDocumentAccess(request(), $encryptedPath)) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Store revoked signature in cache with TTL matching max signature lifetime
        cache()->put(
            "revoked_document_signature:{$request->input('signature')}",
            true,
            now()->addHours(24)
        );

        return response()->json(['message' => 'Signed URL revoked']);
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
        // Extract booking ID from encrypted path: {bookingId}/{type}/{uuid}.enc
        $pathParts = explode('/', $encryptedPath);
        if (empty($pathParts)) {
            return false;
        }

        $bookingId = $pathParts[0];

        // Admin has full access
        if ($request->user() && $request->user()->isAdmin()) {
            return true;
        }

        // Check if authenticated user owns the booking
        if ($request->user()) {
            $booking = Booking::find($bookingId);
            if ($booking && $booking->user_id === $request->user()->id) {
                return true;
            }
        }

        // Check if operator is assigned to this booking
        if (session('operator_id')) {
            $assignment = OperatorBooking::where('booking_id', $bookingId)
                ->where('operator_id', session('operator_id'))
                ->first();
            if ($assignment) {
                return true;
            }
        }

        // Provider access (for provider portal)
        if ($request->user('provider')) {
            $booking = Booking::find($bookingId);
            if ($booking && $booking->provider_id === $request->user('provider')->id) {
                return true;
            }
        }

        // For public tracking page access (signed URLs from email/WhatsApp)
        // The signed URL itself is the authorization - if they have the link, they can access
        // But we still verify the path exists
        if (! $request->user() && ! session('operator_id') && ! $request->user('provider')) {
            // Allow if it's a valid signed URL request (already verified by middleware)
            // Additional check: document must exist
            return $this->documentService->exists($encryptedPath);
        }

        return false;
    }
}
