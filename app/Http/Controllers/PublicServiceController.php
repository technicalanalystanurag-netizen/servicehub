<?php

namespace App\Http\Controllers;

use App\Events\ApplicationCreated;
use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Repositories\ServiceRepository;
use App\Services\BookingNotificationService;
use App\Services\DocumentService;
use App\Services\PaymentScreenshotService;
use DomainException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use OpenApi\Annotations as OA;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * @OA\Info(
 *     title="ServiceHub API",
 *     version="1.0.0",
 *     description="ServiceHub API Documentation - Digital Cafe Online Services",
 *
 *     @OA\Contact(
 *         name="ServiceHub Support",
 *         email="support@servicehub.in",
 *         url="https://servicehub.in"
 *     ),
 *
 *     @OA\License(
 *         name="MIT License",
 *         url="https://opensource.org/licenses/MIT"
 *     )
 * )
 *
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="ServiceHub API Server"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Laravel Sanctum token authentication. Enter token in format: Bearer <token>"
 * )
 * @OA\SecurityScheme(
 *     securityScheme="api_key",
 *     type="apiKey",
 *     name="X-API-Key",
 *     in="header",
 *     description="API Key authentication"
 * )
 */
class PublicServiceController extends Controller
{
    public function __construct(
        protected DocumentService $documentService,
        protected BookingNotificationService $notificationService,
        protected PaymentScreenshotService $paymentScreenshotService,
        protected ServiceRepository $serviceRepository
    ) {}

    /**
     * @OA\Get(
     *     path="/services",
     *     summary="Get service catalog with filters",
     *     description="Get paginated list of services with optional category, search, and price filters",
     *     operationId="getServiceCatalog",
     *     tags={"Services"},
     *
     *     @OA\Parameter(
     *         name="category",
     *         in="query",
     *         description="Filter by category slug",
     *
     *         @OA\Schema(type="string", maxLength=120)
     *     ),
     *
     *     @OA\Parameter(
     *         name="q",
     *         in="query",
     *         description="Search query for service name, description, or Hindi name",
     *
     *         @OA\Schema(type="string", maxLength=120)
     *     ),
     *
     *     @OA\Parameter(
     *         name="min_price",
     *         in="query",
     *         description="Minimum cafe service charge",
     *
     *         @OA\Schema(type="number", format="float", minimum=0)
     *     ),
     *
     *     @OA\Parameter(
     *         name="max_price",
     *         in="query",
     *         description="Maximum cafe service charge",
     *
     *         @OA\Schema(type="number", format="float", minimum=0)
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Successful response with paginated services",
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid price range",
     *     ),
     *     security={{"sanctum": {}, "api_key": {}}}
     * )
     */
    public function index(Request $request): View|RedirectResponse
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:120'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
        ]);
        if (isset($filters['min_price'], $filters['max_price']) && $filters['max_price'] < $filters['min_price']) {
            return back()->withErrors(['max_price' => 'The maximum price must be greater than or equal to the minimum price.']);
        }

        $category = $filters['category'] ?? null;
        $search = $filters['q'] ?? null;

        $categories = $this->serviceRepository->categoriesWithCounts();
        $services = $this->compilePublicCatalogue(
            $this->serviceRepository->catalog(
                $category,
                $search,
                $filters['min_price'] ?? null,
                $filters['max_price'] ?? null,
            )
        );
        $selectedCategory = $category ? $categories->firstWhere('slug', $category) : null;

        return view('services.catalog', [
            'categories' => $categories,
            'services' => $services,
            'totalServiceCount' => $this->serviceRepository->publicServiceCount(),
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'minPrice' => $filters['min_price'] ?? null,
            'maxPrice' => $filters['max_price'] ?? null,
        ]);
    }

    public function category(ServiceCategory $category): View
    {
        abort_unless($category->is_active, 404);

        $services = $this->compilePublicCatalogue($this->serviceRepository->servicesByCategory($category));

        return view('services.category', compact('category', 'services'));
    }

    /**
     * @OA\Get(
     *     path="/services/categories/{category}/hub",
     *     summary="Get enhanced category hub page",
     *     description="Get enhanced category page with sorting options and related categories",
     *     operationId="getCategoryHub",
     *     tags={"Services"},
     *
     *     @OA\Parameter(
     *         name="category",
     *         in="path",
     *         description="Category slug",
     *         required=true,
     *
     *         @OA\Schema(type="string")
     *     ),
     *
     *     @OA\Parameter(
     *         name="sort",
     *         in="query",
     *         description="Sort order: featured, price_asc, price_desc, name_asc, name_desc",
     *
     *         @OA\Schema(type="string", enum={"featured", "price_asc", "price_desc", "name_asc", "name_desc"}, default="featured")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Enhanced category hub with services and sorting",
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Category not found or inactive",
     *     ),
     *     security={{"sanctum": {}, "api_key": {}}}
     * )
     */
    public function categoryHub(ServiceCategory $category): View
    {
        abort_unless($category->is_active, 404);

        $sort = request()->get('sort', 'featured');

        $services = $this->compilePublicCatalogue($this->serviceRepository->servicesByCategory($category, $sort, 16));

        $relatedCategories = $this->serviceRepository->relatedCategories($category);

        return view('services.category-hub', compact('category', 'services', 'relatedCategories', 'sort'));
    }

    /**
     * Compile the public catalogue.
     *
     * Records that cannot be published safely are skipped, and the reason for
     * every skip is logged so an excluded service is never silently dropped.
     */
    private function compilePublicCatalogue(LengthAwarePaginator $services): LengthAwarePaginator
    {
        $services->setCollection(
            $services->getCollection()->filter(function (Service $service): bool {
                $reason = $service->catalogueSkipReason();

                if ($reason === null) {
                    return true;
                }

                Log::warning('Skipped service from the public catalogue: '.$reason, [
                    'service_id' => $service->id,
                    'reason' => $reason,
                ]);

                return false;
            })->values()
        );

        return $services;
    }

    /**
     * @OA\Get(
     *     path="/services/{service}",
     *     summary="Get service details",
     *     description="Get detailed information about a specific service including pricing, documents, and application process",
     *     operationId="getServiceDetails",
     *     tags={"Services"},
     *
     *     @OA\Parameter(
     *         name="service",
     *         in="path",
     *         description="Service slug",
     *         required=true,
     *
     *         @OA\Schema(type="string")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Service details with pricing and document requirements",
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Service not found or not publicly available",
     *     ),
     *     security={{"sanctum": {}, "api_key": {}}}
     * )
     */
    public function show(string $slug): View
    {
        $service = $this->serviceRepository->findPublicBySlug($slug);
        abort_unless($service->isPubliclyAvailable(), 404);

        return view('services.show', compact('service'));
    }

    /**
     * @OA\Get(
     *     path="/services/{service}/apply",
     *     summary="Show service application form",
     *     description="Display the application form for a service with fee breakdown",
     *     operationId="showServiceApply",
     *     tags={"Bookings"},
     *
     *     @OA\Parameter(
     *         name="service",
     *         in="path",
     *         description="Service slug",
     *         required=true,
     *
     *         @OA\Schema(type="string")
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Application form with fee breakdown",
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Service not found or not available",
     *     ),
     *     security={{"sanctum": {}, "api_key": {}}}
     * )
     */
    public function apply(Request $request, Service $service): View|RedirectResponse
    {
        $service->loadMissing('category');
        abort_unless($service->isPubliclyAvailable(), 404);

        if ($service->requiresManualQuote()) {
            return redirect()->route('services.custom-task');
        }

        if (! $service->hasApprovedCafeCharge()) {
            return redirect()->route('services.show', $service)
                ->with('warning', 'The Digital Cafe service charge is awaiting admin approval. No booking or payment was created.');
        }

        $service->load('category');

        return view('bookings.apply', [
            'service' => $service,
            'checklist' => $service->documentChecklistItems(),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/services/{service}/apply",
     *     summary="Submit service application",
     *     description="Create a new service booking with document uploads",
     *     operationId="createBooking",
     *     tags={"Bookings"},
     *
     *     @OA\Parameter(
     *         name="service",
     *         in="path",
     *         description="Service slug",
     *         required=true,
     *
     *         @OA\Schema(type="string")
     *     ),
     *
     *     @OA\RequestBody(
     *         required=true,
     *
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *
     *             @OA\Schema(
     *                 required={"customer_name", "whatsapp_number", "booking_date", "booking_time"},
     *
     *                 @OA\Property(property="customer_name", type="string", maxLength=255, example="Rajesh Kumar"),
     *                 @OA\Property(property="whatsapp_number", type="string", maxLength=20, example="9876543210"),
     *                 @OA\Property(property="customer_email", type="string", format="email", example="rajesh@example.com"),
     *                 @OA\Property(property="customer_notes", type="string", maxLength=2000, example="Please process urgently"),
     *                 @OA\Property(property="booking_date", type="string", format="date", example="2026-12-20"),
     *                 @OA\Property(property="booking_time", type="string", format="time", example="10:30"),
     *                 @OA\Property(
     *                     property="documents",
     *                     type="array",
     *
     *                     @OA\Items(type="string", format="binary"),
     *                     description="Document files (JPG, PNG, PDF) max 25MB each"
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=201,
     *         description="Booking created successfully with tracking code",
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation error",
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Service not found or not available",
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation failed",
     *     ),
     *     security={{"sanctum": {}, "api_key": {}}}
     * )
     */
    public function store(Request $request, Service $service): RedirectResponse
    {
        $service->loadMissing('category');
        if (! $service->isPubliclyAvailable()) {
            return back()->with('error', 'This service is not currently available.');
        }
        if ($service->requiresManualQuote()) {
            return redirect()->route('services.custom-task');
        }
        if (! $service->hasApprovedCafeCharge()) {
            return redirect()->route('services.show', $service)
                ->with('warning', 'The Digital Cafe service charge is awaiting admin approval. No booking or payment was created.');
        }

        // Check for duplicate submission (same user, same service, same phone, within last 5 minutes)
        if ($this->notificationService->isDuplicateBooking(auth()->id(), $service->id, $request->input('whatsapp_number'), 5)) {
            return back()->withErrors(['_duplicate' => 'A similar application has already been submitted recently. Please wait before submitting again.']);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'string', 'max:20'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_notes' => ['nullable', 'string', 'max:2000'],
            'work_description' => ['nullable', 'string', 'max:2000'],
            'other_work' => ['nullable', 'string', 'max:500'],
            'notification_opt_in' => ['nullable', 'boolean'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'booking_time' => ['required', 'date_format:H:i'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'max:25600', 'mimes:jpg,jpeg,png,pdf'], // 25MB
            'additional_documents' => ['nullable', 'array'],
            'additional_documents.*' => ['file', 'max:25600', 'mimes:jpg,jpeg,png,pdf'], // 25MB
        ]);

        $trackingCode = $this->generateTrackingCode();
        $receiptNumber = $this->generateReceiptNumber();

        $booking = $service->bookings()->create([
            'user_id' => auth()->id(),
            'customer_name' => $validated['customer_name'],
            'whatsapp_number' => $validated['whatsapp_number'],
            'customer_email' => $validated['customer_email'] ?? $this->fallbackCustomerEmail(),
            'booking_date' => $validated['booking_date'],
            'booking_time' => $validated['booking_time'],
            'tracking_code' => $trackingCode,
            'receipt_number' => $receiptNumber,
            'total_amount' => $service->cafe_service_charge,
            'payment_method' => 'pending',
            'customer_notes' => $validated['customer_notes'] ?? null,
            'work_description' => $validated['work_description'] ?? null,
            'other_work' => $validated['other_work'] ?? null,
            'notification_opt_in' => (bool) ($validated['notification_opt_in'] ?? false),
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        // Handle document uploads with encryption at rest. Checklist uploads are
        // keyed by their position in the service's published checklist so the
        // stored document keeps the label the customer saw on the form.
        $this->storeUploadedDocuments($booking, $service, $request->file('documents', []));

        foreach ($request->file('additional_documents', []) as $file) {
            if (! $file) {
                continue;
            }

            $stored = $this->documentService->storeEncrypted($file, $booking->id, 'additional');

            $booking->documents()->create([
                'document_type' => 'additional',
                'document_label' => 'Additional Document',
                'file_path' => $stored['encrypted_path'],
                'original_name' => $stored['original_name'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['file_size'],
                'is_verified' => false,
            ]);
        }

        // Fire event for admin notifications (after booking is saved in DB)
        event(new ApplicationCreated($booking));

        // Send customer confirmation email via BookingNotificationService (after booking is saved)
        $this->notificationService->notifyNewBooking($booking);

        return redirect()->route('orders.track', ['code' => $trackingCode])
            ->with('success', 'Your service request was received. Tracking code: '.$trackingCode.'. Complete the payment step below to move your request forward.');
    }

    /**
     * The address a booking notification is sent to.
     *
     * The application form only asks for an email because a customer may want
     * to use a different one, but the signed-in customer always has a verified
     * address. Falling back to it means a request can never be created without
     * a notification target, which is what the "work started" e-mail needs.
     */
    private function fallbackCustomerEmail(): ?string
    {
        $email = auth()->user()?->email;

        return is_string($email) && $email !== '' ? $email : null;
    }

    /**
     * Persist the uploaded supporting documents against the booking.
     *
     * Checklist uploads arrive keyed by their position in the service's
     * published checklist, so the stored document keeps the exact label the
     * customer saw on the apply form. Legacy named slots are still accepted
     * for links that were built before the checklist form existed.
     *
     * @param  array<int|string, mixed>  $uploads
     */
    protected function storeUploadedDocuments(Booking $booking, Service $service, array $uploads): void
    {
        $checklist = $service->documentChecklistItems();
        $legacyLabels = [
            'aadhaar' => 'Aadhaar Card / ID Proof',
            'photo' => 'Passport Size Photo',
            'signature' => 'Candidate Signature',
            'marksheet' => 'Marksheet / Certificate',
            'other' => 'Other Document',
        ];

        foreach ($uploads as $key => $file) {
            if (! $file) {
                continue;
            }

            $isChecklistItem = is_numeric($key) && isset($checklist[(int) $key]);

            $label = $isChecklistItem
                ? $checklist[(int) $key]['label']
                : ($legacyLabels[$key] ?? 'Other Document');

            $documentType = $isChecklistItem
                ? 'checklist'
                : (is_string($key) ? $key : 'other');

            $stored = $this->documentService->storeEncrypted($file, $booking->id, $documentType);

            $booking->documents()->create([
                'document_type' => $documentType,
                'document_label' => $label,
                'file_path' => $stored['encrypted_path'],
                'original_name' => $stored['original_name'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['file_size'],
                'is_verified' => false,
            ]);
        }
    }

    public function track(Request $request): View
    {
        $code = $request->query('code');
        $booking = null;
        $paymentQr = null;
        $whatsappShareUrl = null;
        $canUploadPaymentScreenshot = false;
        $paymentScreenshotUrl = null;
        $canSubmitRequest = false;
        $canViewReplacementDocuments = false;
        $requiresQuote = false;

        if ($code) {
            $booking = Booking::with([
                'service',
                'documents',
                'replacements',
                'currentOperator',
                'paymentScreenshotDocument',
            ])->where('tracking_code', $code)->first();

            if ($booking) {
                // A booking without a confirmed charge is still being quoted:
                // there is no amount to pay and no payment evidence to upload.
                $requiresQuote = $booking->total_amount === null
                    || $booking->service?->requiresManualQuote() === true;

                $paymentQr = $this->generateDemoQr($booking);
                $canUploadPaymentScreenshot = $this->isBookingOwner($booking)
                    && $this->paymentScreenshotService->canUpload($booking);
                $canSubmitRequest = $this->isBookingOwner($booking);
                $paymentScreenshotUrl = $this->canViewPaymentScreenshot($booking)
                    ? $booking->paymentScreenshotDocument?->url()
                    : null;
                $canViewReplacementDocuments = $this->canViewPaymentScreenshot($booking);
                $whatsappShareUrl = $this->paymentScreenshotService->canUpload($booking)
                    ? $this->buildWhatsAppShareUrl($booking)
                    : null;
            }
        }

        return view('orders.track', compact(
            'booking',
            'code',
            'paymentQr',
            'whatsappShareUrl',
            'canUploadPaymentScreenshot',
            'canSubmitRequest',
            'paymentScreenshotUrl',
            'canViewReplacementDocuments',
            'requiresQuote'
        ));
    }

    public function submitPaymentScreenshot(Request $request, Booking $booking): RedirectResponse
    {
        if (! $this->canSubmitPaymentScreenshot($request, $booking)) {
            abort(403, 'A valid booking-owner session or signed tracking link is required.');
        }

        $request->validate([
            'payment_screenshot' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        try {
            $this->paymentScreenshotService->store(
                $booking,
                $request->file('payment_screenshot')
            );
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', 'The payment screenshot could not be stored securely. Please try again.');
        }

        return redirect()->route('orders.track', ['code' => $booking->tracking_code])
            ->with('success', 'Payment screenshot uploaded securely for admin review.');
    }

    /**
     * Final customer-side submit: hand the completed request to the admin desk.
     *
     * The booking itself already exists (the admin can see it from the moment
     * the form is sent); this marks the customer as having confirmed the
     * request, including the payment screenshot, so the desk knows the ticket
     * is ready to work on.
     *
     * Only the booking owner (or a holder of a short-lived signed tracking
     * link) may confirm a request — the tracking code alone is not enough,
     * otherwise anyone who guessed it could submit work on a customer's desk.
     */
    public function submitRequest(Request $request, Booking $booking): RedirectResponse
    {
        if (! $this->canActOnBooking($request, $booking)) {
            abort(403, 'A valid booking-owner session or signed tracking link is required.');
        }

        $booking->update([
            'customer_submitted_at' => $booking->customer_submitted_at ?: now(),
        ]);

        return redirect()->route('orders.track', ['code' => $booking->tracking_code])
            ->with('success', 'Your request was submitted to the Digital Cafe desk. You will get an email as soon as work starts.');
    }

    protected function generateDemoQr(Booking $booking): ?string
    {
        // A booking without a confirmed charge has no amount to pay, so no
        // payment QR is generated for it.
        if ($booking->total_amount === null) {
            return null;
        }

        $amount = number_format((float) $booking->total_amount, 2, '.', '');
        $payload = 'upi://pay?pa=demo@upi&pn=Digital%20Cafe&am='.$amount.'&cu=INR&tn='.urlencode('ServiceHub '.$booking->tracking_code);

        try {
            $svg = QrCode::format('svg')->size(220)->margin(1)->generate($payload);

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function buildWhatsAppShareUrl(Booking $booking): ?string
    {
        if (app()->environment('qa')) {
            return null;
        }

        $adminNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number'));

        if ($adminNumber === '') {
            return null;
        }

        $message = "Payment evidence for tracking code {$booking->tracking_code}\n"
            .'Service: '.($booking->service?->name ?? 'Service')."\n"
            .'Amount: Rs '.number_format((float) ($booking->total_amount ?? 0), 2)."\n"
            .'Please attach the payment screenshot in this chat.'."\n"
            .'Track: '.route('orders.track', ['code' => $booking->tracking_code]);

        return 'https://wa.me/'.$adminNumber.'?text='.rawurlencode($message);
    }

    private function canSubmitPaymentScreenshot(Request $request, Booking $booking): bool
    {
        return $this->canActOnBooking($request, $booking);
    }

    /**
     * Shared authorisation gate for customer actions on a tracked booking.
     *
     * Either the request comes from the authenticated booking owner, or it
     * carries a valid short-lived signature issued by the desk.
     */
    private function canActOnBooking(Request $request, Booking $booking): bool
    {
        if ($this->isBookingOwner($booking)) {
            return true;
        }

        return $request->hasValidSignature();
    }

    private function isBookingOwner(Booking $booking): bool
    {
        $user = auth()->user();

        return $user !== null
            && $booking->user_id !== null
            && (int) $user->id === (int) $booking->user_id;
    }

    private function canViewPaymentScreenshot(Booking $booking): bool
    {
        if ($this->isBookingOwner($booking) || auth()->user()?->isAdmin()) {
            return true;
        }

        if (session('operator_id') && $booking->operatorAssignments()
            ->where('operator_id', session('operator_id'))
            ->exists()) {
            return true;
        }

        $provider = auth()->user('provider');

        return $provider !== null
            && $booking->provider_id !== null
            && (int) $provider->id === (int) $booking->provider_id;
    }

    // Individual service pages (cafe-style)
    public function pancard(): RedirectResponse
    {
        return $this->legacyServiceRedirect('pan-card');
    }

    public function aadhar(): RedirectResponse
    {
        return $this->legacyServiceRedirect('aadhaar-card');
    }

    public function formFilling(): RedirectResponse
    {
        return $this->legacyServiceRedirect('online-form-filling');
    }

    public function printing(): RedirectResponse
    {
        return $this->legacyServiceRedirect('document-printing');
    }

    public function photoFrame(): RedirectResponse
    {
        return redirect()->route('services.catalog')->with('warning', 'This legacy service is not part of the reviewed Digital Cafe catalog.');
    }

    public function resume(): RedirectResponse
    {
        return $this->legacyServiceRedirect('resume-cv-preparation');
    }

    public function poster(): RedirectResponse
    {
        return redirect()->route('services.catalog')->with('warning', 'This legacy service is not part of the reviewed Digital Cafe catalog.');
    }

    public function marriageCard(): RedirectResponse
    {
        return redirect()->route('services.catalog')->with('warning', 'This legacy service is not part of the reviewed Digital Cafe catalog.');
    }

    public function allCard(): RedirectResponse
    {
        return $this->legacyServiceRedirect('document-printing');
    }

    // Keep the legacy endpoint available without accepting a generic, unverified filing.
    public function onlineForm(Request $request): RedirectResponse
    {
        return redirect()->route('services.catalog')
            ->with('warning', 'The legacy generic form did not submit an application or create a booking. Please choose a reviewed service from the catalog.');
    }

    public function customTask(): View|RedirectResponse
    {
        $service = Service::query()->where('slug', 'custom-digital-paperwork-tasks')->with('category')->first();
        if (! $service || ! $service->isPubliclyAvailable() || ! $service->requiresManualQuote()) {
            return redirect()->route('services.catalog')
                ->with('warning', 'Custom digital paperwork requests are not open until an administrator reviews and publishes the service.');
        }

        return view('services.custom-task', compact('service'));
    }

    public function customTaskStore(Request $request): RedirectResponse
    {
        $service = Service::query()->where('slug', 'custom-digital-paperwork-tasks')->with('category')->first();
        if (! $service || ! $service->isPubliclyAvailable() || ! $service->requiresManualQuote()) {
            return redirect()->route('services.catalog')
                ->with('warning', 'Custom digital paperwork requests are not open until an administrator reviews and publishes the service.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'task_description' => ['required', 'string', 'max:2000'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'booking_time' => ['required', 'date_format:H:i'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'max:25600', 'mimes:jpg,jpeg,png,pdf'],
        ]);

        // Check for duplicate submission (same user, same service, same phone, within last 5 minutes)
        if ($this->notificationService->isDuplicateBooking(auth()->id(), $service->id, $validated['phone'], 5)) {
            return back()->withErrors(['_duplicate' => 'A similar application has already been submitted recently. Please wait before submitting again.']);
        }

        $trackingCode = $this->generateTrackingCode();
        $receiptNumber = $this->generateReceiptNumber();

        $booking = $service->bookings()->create([
            'user_id' => auth()->id(),
            'customer_name' => $validated['name'],
            'whatsapp_number' => $validated['phone'],
            'customer_email' => $validated['email'] ?? null,
            'booking_date' => $validated['booking_date'],
            'booking_time' => $validated['booking_time'],
            'tracking_code' => $trackingCode,
            'receipt_number' => $receiptNumber,
            'total_amount' => null,
            'payment_method' => 'pending',
            'customer_notes' => $validated['task_description'],
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $stored = $this->documentService->storeEncrypted($file, $booking->id, 'custom_task');
                $booking->documents()->create([
                    'document_type' => 'other',
                    'document_label' => 'Custom Task Document',
                    'file_path' => $stored['encrypted_path'],
                    'original_name' => $stored['original_name'],
                    'mime_type' => $stored['mime_type'],
                    'file_size' => $stored['file_size'],
                    'is_verified' => false,
                ]);
            }
        }

        // Fire event for admin notifications (after booking is saved in DB)
        event(new ApplicationCreated($booking));

        // Send customer confirmation email via BookingNotificationService (after booking is saved)
        $this->notificationService->notifyNewBooking($booking);

        return redirect()->route('orders.track', ['code' => $trackingCode])
            ->with('success', 'Your custom task request was received for operator review. No official application was filed and no fee was charged. Tracking code: '.$trackingCode);
    }

    private function legacyServiceRedirect(string $slug): RedirectResponse
    {
        $service = Service::query()->where('slug', $slug)->with('category')->first();

        if ($service?->isPubliclyAvailable()) {
            return redirect()->route('services.show', $service);
        }

        return redirect()->route('services.catalog')
            ->with('warning', 'This service is not available until an administrator reviews and publishes it.');
    }

    private function generateTrackingCode(): string
    {
        // Format: TDP-XXXX-XXXX
        do {
            $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
            $segment1 = '';
            $segment2 = '';
            for ($i = 0; $i < 4; $i++) {
                $segment1 .= $chars[random_int(0, strlen($chars) - 1)];
                $segment2 .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $code = "TDP-{$segment1}-{$segment2}";
        } while (Booking::where('tracking_code', $code)->exists());

        return $code;
    }

    private function generateReceiptNumber(): string
    {
        do {
            $code = 'RCP-'.Str::upper(Str::random(10));
        } while (Booking::where('receipt_number', $code)->exists());

        return $code;
    }
}
