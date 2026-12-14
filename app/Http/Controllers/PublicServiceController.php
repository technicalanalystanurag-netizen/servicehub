<?php

namespace App\Http\Controllers;

use App\Events\ApplicationCreated;
use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\BookingNotificationService;
use App\Services\DocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenApi\Annotations as OA;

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
        protected BookingNotificationService $notificationService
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

        $categories = ServiceCategory::active()->get();
        $services = Service::active()->with(['category', 'provider', 'images'])
            ->when(isset($filters['min_price']), fn ($query) => $query
                ->whereNotNull('cafe_charge_approved_at')
                ->whereNotNull('cafe_service_charge')
                ->where('cafe_service_charge', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($query) => $query
                ->whereNotNull('cafe_charge_approved_at')
                ->whereNotNull('cafe_service_charge')
                ->where('cafe_service_charge', '<=', $filters['max_price']));

        if ($category) {
            $categoryModel = $categories->firstWhere('slug', $category);
            if ($categoryModel) {
                $services->where('category_id', $categoryModel->id);
            }
        }

        if ($search) {
            $services->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('hindi_name', 'like', "%{$search}%");
            });
        }

        $services = $services->orderByDesc('is_featured')->orderBy('name')->paginate(12)->withQueryString();
        $selectedCategory = $category ? $categories->firstWhere('slug', $category) : null;

        return view('services.catalog', [
            'categories' => $categories,
            'services' => $services,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'minPrice' => $filters['min_price'] ?? null,
            'maxPrice' => $filters['max_price'] ?? null,
        ]);
    }

    public function category(ServiceCategory $category): View
    {
        abort_unless($category->is_active, 404);

        $services = Service::active()
            ->where('category_id', $category->id)
            ->with(['category', 'images'])
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->paginate(12);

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

        $services = Service::active()
            ->where('category_id', $category->id)
            ->with(['category', 'images'])
            ->when($sort === 'price_asc', fn ($q) => $q
                ->whereNotNull('cafe_charge_approved_at')
                ->whereNotNull('cafe_service_charge')
                ->orderBy('cafe_service_charge', 'asc'))
            ->when($sort === 'price_desc', fn ($q) => $q
                ->whereNotNull('cafe_charge_approved_at')
                ->whereNotNull('cafe_service_charge')
                ->orderBy('cafe_service_charge', 'desc'))
            ->when($sort === 'name_asc', fn ($q) => $q->orderBy('name', 'asc'))
            ->when($sort === 'name_desc', fn ($q) => $q->orderBy('name', 'desc'))
            ->when($sort === 'featured', fn ($q) => $q->orderByDesc('is_featured'))
            ->orderBy('name')
            ->paginate(16)->withQueryString();

        $relatedCategories = ServiceCategory::active()
            ->where('id', '!=', $category->id)
            ->withCount(['services' => fn ($q) => $q->active()])
            ->orderBy('sort_order')
            ->get();

        return view('services.category-hub', compact('category', 'services', 'relatedCategories', 'sort'));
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
    public function show(Service $service): View
    {
        $service->load(['category', 'provider', 'images']);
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

        return view('bookings.apply', compact('service'));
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
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'booking_time' => ['required', 'date_format:H:i'],
            'documents' => ['nullable', 'array'],
            'documents.*' => ['file', 'max:25600', 'mimes:jpg,jpeg,png,pdf'], // 25MB
        ]);

        $trackingCode = $this->generateTrackingCode();
        $receiptNumber = $this->generateReceiptNumber();

        $booking = $service->bookings()->create([
            'user_id' => auth()->id(),
            'customer_name' => $validated['customer_name'],
            'whatsapp_number' => $validated['whatsapp_number'],
            'customer_email' => $validated['customer_email'] ?? null,
            'booking_date' => $validated['booking_date'],
            'booking_time' => $validated['booking_time'],
            'tracking_code' => $trackingCode,
            'receipt_number' => $receiptNumber,
            'total_amount' => $service->cafe_service_charge,
            'payment_method' => 'pending',
            'customer_notes' => $validated['customer_notes'] ?? null,
            'status' => 'pending',
            'payment_status' => 'pending_review',
        ]);

        // Handle document uploads with encryption at rest
        if ($request->hasFile('documents')) {
            $documentTypes = ['aadhaar' => 'Aadhaar Card / ID Proof', 'photo' => 'Passport Size Photo', 'signature' => 'Candidate Signature', 'marksheet' => 'Marksheet / Certificate', 'other' => 'Other Document'];

            foreach ($documentTypes as $typeKey => $documentLabel) {
                if (! $request->hasFile("documents.{$typeKey}")) {
                    continue;
                }

                $file = $request->file("documents.{$typeKey}");

                // Store with encryption at rest
                $stored = $this->documentService->storeEncrypted($file, $booking->id, $typeKey);

                $booking->documents()->create([
                    'document_type' => $typeKey,
                    'document_label' => $documentLabel,
                    'file_path' => $stored['encrypted_path'], // Store encrypted path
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
            ->with('success', 'Your Digital Cafe service request was received. No application has been filed with an official portal. Tracking code: '.$trackingCode);
    }

    public function track(Request $request): View
    {
        $code = $request->query('code');
        $booking = null;

        if ($code) {
            $booking = Booking::with(['service', 'documents', 'replacements', 'currentOperator'])->where('tracking_code', $code)->first();
        }

        return view('orders.track', compact('booking', 'code'));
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
