<?php

use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdminOperatorController;
use App\Http\Controllers\AdminWorkspaceController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentReplacementController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\Provider\Auth\ProviderSessionController;
use App\Http\Controllers\Provider\ProviderPortalController;
use App\Http\Controllers\PublicServiceController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettlementController;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Support\Facades\Route;

// Public home
Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome', [
        'homepageCategories' => ServiceCategory::active()->get(['name', 'slug']),
        'homepagePricingGroups' => Service::active()
            ->with('category')
            ->orderBy('name')
            ->get()
            ->filter(fn (Service $service) => ! $service->is_test
                && ! $service->requiresManualQuote()
                && $service->catalogueSkipReason() === null
                && $service->hasApprovedCafeCharge())
            ->groupBy(fn (Service $service) => $service->category->name)
            ->map(fn ($services, string $categoryName) => [
                'title' => $categoryName,
                'hindi' => $services->first()->category->hindi_name ?? '',
                'items' => $services->take(5)->map(fn (Service $service) => [
                    $service->name,
                    '₹'.number_format((float) $service->cafe_service_charge, 0),
                ])->values()->all(),
            ])
            ->filter(fn (array $group) => $group['items'] !== [])
            ->take(6)
            ->values()
            ->all(),
        'featuredServices' => Service::featured()
            ->with(['category', 'images'])
            ->latest()
            ->take(3)
            ->get(),
    ]);
})->name('home');

// Public service catalog (no auth)
Route::get('/services', [PublicServiceController::class, 'index'])->name('services.catalog');
Route::get('/services/categories/{category:slug}', [PublicServiceController::class, 'category'])->name('services.category');
Route::get('/services/categories/{category:slug}/hub', [PublicServiceController::class, 'categoryHub'])->name('services.category-hub');
Route::get('/services/{service}', [PublicServiceController::class, 'show'])->name('services.show');

// Application forms and document uploads require a signed-in customer with a verified email.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/services/{service}/apply', [PublicServiceController::class, 'apply'])
        ->name('services.apply')
        ->middleware('throttle:20,1');
    Route::post('/services/{service}/apply', [PublicServiceController::class, 'store'])
        ->name('services.apply.store')
        ->middleware('throttle:5,1');
});

// Individual service pages (cafe-style - each posts to online_form)
Route::get('/pancard', [PublicServiceController::class, 'pancard'])->name('services.pancard');
Route::get('/aadhar', [PublicServiceController::class, 'aadhar'])->name('services.aadhar');
Route::get('/form-filling', [PublicServiceController::class, 'formFilling'])->name('services.form-filling');
Route::get('/printing', [PublicServiceController::class, 'printing'])->name('services.printing');
Route::get('/photo-frame', [PublicServiceController::class, 'photoFrame'])->name('services.photo-frame');
Route::get('/resume', [PublicServiceController::class, 'resume'])->name('services.resume');
Route::get('/poster', [PublicServiceController::class, 'poster'])->name('services.poster');
Route::get('/marriage-card', [PublicServiceController::class, 'marriageCard'])->name('services.marriage-card');
Route::get('/allcard', [PublicServiceController::class, 'allCard'])->name('services.allcard');

// Unified online form endpoint (all service pages POST here) - requires verified email
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/online-form', [PublicServiceController::class, 'onlineForm'])
        ->name('services.online-form')
        ->middleware('throttle:10,1');
});

// Custom task submission (easyformapply.com style) - requires verified email
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/custom-task', [PublicServiceController::class, 'customTask'])->name('services.custom-task');
    Route::post('/custom-task', [PublicServiceController::class, 'customTaskStore'])
        ->name('services.custom-task.store')
        ->middleware('throttle:5,1');
});

// Public order tracking
Route::get('/track', [PublicServiceController::class, 'track'])->middleware('throttle:30,1')->name('orders.track');
Route::post('/track/{booking:tracking_code}/payment-screenshot', [PublicServiceController::class, 'submitPaymentScreenshot'])
    ->name('bookings.payment-screenshot')
    ->middleware('throttle:10,1');
Route::post('/track/{booking:tracking_code}/submit', [PublicServiceController::class, 'submitRequest'])
    ->name('orders.submit')
    ->middleware('throttle:10,1');

// Payment routes
Route::middleware('auth')->group(function () {
    Route::post('/bookings/{booking}/payment/initiate', [PaymentController::class, 'initiate'])->name('bookings.payment.initiate');
    Route::get('/bookings/{booking}/payment/return', [PaymentController::class, 'return'])->name('bookings.payment.return');
    Route::get('/bookings/{booking}/payment/qa-complete', [PaymentController::class, 'qaComplete'])->name('bookings.payment.qa-complete');
});

Route::post('/payment/webhook', [PaymentController::class, 'webhook'])
    ->name('payment.webhook')
    ->middleware('throttle:30,1');

// Policy pages
Route::get('/privacy', [PolicyController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PolicyController::class, 'terms'])->name('terms');
Route::get('/refund-cancellation-policy', [PolicyController::class, 'refund'])->name('refund');
Route::get('/data-deletion', [PolicyController::class, 'dataDeletion'])->name('data.deletion');
Route::post('/data-deletion', [PolicyController::class, 'submitDeletion'])->name('data.deletion.submit');
Route::get('/contact', [PolicyController::class, 'contact'])->name('contact');
Route::post('/contact', [PolicyController::class, 'submitContact'])
    ->name('contact.submit')
    ->middleware('throttle:5,1');

// Language switching
Route::post('/language/switch', [LanguageController::class, 'switch'])->name('language.switch');
Route::get('/language', [LanguageController::class, 'index'])->name('language.index');
Route::get('/language/current', [LanguageController::class, 'current'])->name('language.current');

// Refund routes
Route::middleware('auth')->group(function () {
    // Customer requests refund
    Route::post('/bookings/{booking}/refund', [RefundController::class, 'request'])->name('bookings.refund.request');
    // Customer views their refunds
    Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
    // View specific refund
    Route::get('/refunds/{refund}', [RefundController::class, 'show'])->name('refunds.show');

    // Customer quotation lifecycle
    Route::get('/bookings/{booking}/quotation', [QuotationController::class, 'show'])->name('bookings.quotation.show');
    Route::post('/bookings/{booking}/quotation/accept', [QuotationController::class, 'accept'])->name('bookings.quotation.accept')->middleware('throttle:10,1');
    Route::post('/bookings/{booking}/quotation/decline', [QuotationController::class, 'decline'])->name('bookings.quotation.decline')->middleware('throttle:10,1');
    Route::post('/bookings/{booking}/quotation/clarify', [QuotationController::class, 'clarify'])->name('bookings.quotation.clarify')->middleware('throttle:10,1');
});

Route::middleware('admin')->group(function () {
    // Admin views all refunds
    Route::get('/admin/refunds', [RefundController::class, 'adminIndex'])->name('admin.refunds.index');
    Route::get('/admin/refunds/stats', [RefundController::class, 'stats'])->name('admin.refunds.stats');
    // Admin approves/processes/rejects refund
    Route::patch('/admin/refunds/{refund}/approve', [RefundController::class, 'approve'])->name('admin.refunds.approve');
    Route::patch('/admin/refunds/{refund}/process', [RefundController::class, 'process'])->name('admin.refunds.process');
    Route::patch('/admin/refunds/{refund}/reconcile', [RefundController::class, 'reconcile'])->name('admin.refunds.reconcile');
    Route::patch('/admin/refunds/{refund}/reject', [RefundController::class, 'reject'])->name('admin.refunds.reject');
    Route::get('/admin/refunds/{refund}', [RefundController::class, 'show'])->name('admin.refunds.show');

    // Admin settlement desk
    Route::prefix('admin/settlements')->name('admin.settlements.')->group(function () {
        Route::get('/', [SettlementController::class, 'index'])->name('index');
        Route::post('/calculate', [SettlementController::class, 'calculate'])->name('calculate');
        Route::get('/{settlement}', [SettlementController::class, 'show'])->name('show');
        Route::patch('/{settlement}/approve', [SettlementController::class, 'approve'])->name('approve');
        Route::patch('/{settlement}/process', [SettlementController::class, 'process'])->name('process');
        Route::patch('/{settlement}/reverse', [SettlementController::class, 'reverse'])->name('reverse');
    });

    // Admin quotation lifecycle
    Route::post('/admin/bookings/{booking}/quotations', [QuotationController::class, 'store'])->name('admin.quotations.store');
    Route::get('/admin/quotations/{quotation}', [QuotationController::class, 'adminShow'])->name('admin.quotations.show');
    Route::put('/admin/quotations/{quotation}', [QuotationController::class, 'update'])->name('admin.quotations.update');
    Route::post('/admin/quotations/{quotation}/send', [QuotationController::class, 'send'])->name('admin.quotations.send');
});

// Secure document access (signed URLs with encryption at rest)
Route::get('/documents/download/{encrypted_path}', [DocumentController::class, 'download'])
    ->name('documents.download')
    ->where('encrypted_path', '.*');

Route::get('/documents/stream/{encrypted_path}', [DocumentController::class, 'stream'])
    ->name('documents.stream')
    ->where('encrypted_path', '.*');

// Document API (for generating signed URLs programmatically)
Route::middleware('auth')->group(function () {
    Route::post('/documents/signed-url', [DocumentController::class, 'generateSignedUrl'])->name('documents.signed-url');
    Route::post('/documents/revoke-url', [DocumentController::class, 'revokeSignedUrl'])->name('documents.revoke-url');
});

// Receipt routes
Route::middleware('auth')->group(function () {
    Route::get('/bookings/{booking}/receipt/preview', [ReceiptController::class, 'preview'])->name('bookings.receipt.preview');
    Route::get('/bookings/{booking}/receipt/download', [ReceiptController::class, 'download'])->name('bookings.receipt.download');
    Route::get('/bookings/{booking}/receipt/stream', [ReceiptController::class, 'stream'])->name('bookings.receipt.stream');
    Route::post('/bookings/{booking}/receipt/generate', [ReceiptController::class, 'generate'])->name('bookings.receipt.generate');
});

// Document Replacement API (citizen staging + operator review)
Route::middleware('auth')->group(function () {
    // Citizen: Stage replacement for a booking's document
    Route::post('/bookings/{booking}/documents/replacements', [DocumentReplacementController::class, 'store'])
        ->name('bookings.documents.replacements.store');

    // Citizen: List pending replacements for a booking (tracking modal)
    Route::get('/bookings/{booking}/documents/replacements', [DocumentReplacementController::class, 'index'])
        ->name('bookings.documents.replacements.index');

    // Citizen: Cancel a staged replacement before review
    Route::delete('/bookings/{booking}/documents/replacements/{replacement}', [DocumentReplacementController::class, 'cancel'])
        ->name('bookings.documents.replacements.cancel');
});

// Operator: Review replacements (approve/reject)
Route::middleware('operator')->group(function () {
    Route::get('/operator/replacements', [DocumentReplacementController::class, 'pending'])
        ->name('operator.replacements.pending');

    Route::patch('/operator/replacements/{replacement}/review', [DocumentReplacementController::class, 'review'])
        ->name('operator.replacements.review');

    Route::post('/operator/replacements/{replacement}/commit', [DocumentReplacementController::class, 'commit'])
        ->name('operator.replacements.commit');
});

// Admin: Also allow admin to review/commit
Route::middleware('admin')->group(function () {
    Route::patch('/admin/replacements/{replacement}/review', [DocumentReplacementController::class, 'review'])
        ->name('admin.replacements.review');

    Route::post('/admin/replacements/{replacement}/commit', [DocumentReplacementController::class, 'commit'])
        ->name('admin.replacements.commit');
});

// Provider routes
Route::middleware('guest:provider')->prefix('provider')->name('provider.')->group(function () {
    Route::get('/login', [ProviderSessionController::class, 'create'])->name('login');
    Route::post('/login', [ProviderSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth:provider', 'provider.active'])->prefix('provider')->name('provider.')->group(function () {
    Route::post('/logout', [ProviderSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [ProviderPortalController::class, 'dashboard'])->name('dashboard');
    Route::patch('/availability', [ProviderPortalController::class, 'updateAvailability'])->name('availability.update');
    Route::get('/bookings', [ProviderPortalController::class, 'bookings'])->name('bookings.index');
    Route::get('/bookings/{booking}', [ProviderPortalController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/accept', [ProviderPortalController::class, 'accept'])->name('bookings.accept');
    Route::patch('/bookings/{booking}/reject', [ProviderPortalController::class, 'reject'])->name('bookings.reject');
    Route::patch('/bookings/{booking}/status', [ProviderPortalController::class, 'updateStatus'])->name('bookings.status.update');
});

// Customer routes (auth required)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfilePhotoController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile/photo', [ProfilePhotoController::class, 'update'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');
    Route::resource('bookings', BookingController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/bookings/{booking}/receipt', [BookingController::class, 'reuploadReceipt'])->name('bookings.receipt.update');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        // Administrative workspace
        Route::get('/', [AdminWorkspaceController::class, 'dashboard'])->name('dashboard');
        Route::get('/workspace', [AdminWorkspaceController::class, 'workspace'])->name('workspace');
        Route::get('/history', [AdminWorkspaceController::class, 'history'])->name('history');
        Route::get('/requests', [AdminWorkspaceController::class, 'requests'])->name('requests');
        Route::get('/operator-desk', [AdminWorkspaceController::class, 'operators'])->name('operators.activity');
        Route::get('/audit-trail', [AdminWorkspaceController::class, 'audit'])->name('audit');

        Route::prefix('requests')->name('requests.')->group(function () {
            Route::patch('/{booking}/claim', [AdminWorkspaceController::class, 'claim'])->name('claim');
            Route::patch('/{booking}/release', [AdminWorkspaceController::class, 'release'])->name('release');
            Route::patch('/{booking}/assign', [AdminWorkspaceController::class, 'assign'])->name('assign');
            Route::patch('/{booking}/accept', [AdminWorkspaceController::class, 'accept'])->name('accept');
            Route::patch('/{booking}/reject', [AdminWorkspaceController::class, 'reject'])->name('reject');
            Route::patch('/{booking}/progress', [AdminWorkspaceController::class, 'progress'])->name('progress');
            Route::patch('/{booking}/request-documents', [AdminWorkspaceController::class, 'requestDocuments'])->name('documents');
            Route::patch('/{booking}/complete', [AdminWorkspaceController::class, 'complete'])->name('complete');
        });

        Route::get('/providers/performance', [ProviderController::class, 'performance'])->name('providers.performance');
        Route::resource('providers', ProviderController::class);
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::delete('/services/{service}/images/{image}', [ServiceController::class, 'destroyImage'])->name('services.images.destroy');
        Route::patch('/services/{service}/images/reorder', [ServiceController::class, 'reorderImages'])->name('services.images.reorder');
        Route::get('/bookings', [BookingController::class, 'adminIndex'])->name('bookings.index');

        // Keep the static processing route above the dynamic booking route.
        // Otherwise /bookings/process is captured as a booking ID.
        Route::get('/bookings/process', [BookingController::class, 'adminProcess'])->name('bookings.process');
        Route::get('/bookings/{booking}/process', [BookingController::class, 'processShow'])->name('bookings.process.show');
        Route::patch('/bookings/{booking}/process', [BookingController::class, 'processUpdate'])->name('bookings.process.update');
        Route::patch('/bookings/{booking}/complete', [BookingController::class, 'processComplete'])->name('bookings.process.complete');

        Route::get('/bookings/{booking}', [BookingController::class, 'adminShow'])->name('bookings.show');
        Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.update-status');
        Route::patch('/bookings/{booking}/payment', [BookingController::class, 'reviewPayment'])->name('bookings.review-payment');
        Route::patch('/bookings/{booking}/proof', [BookingController::class, 'reviewProof'])->name('bookings.review-proof');
        Route::delete('/bookings/{booking}', [BookingController::class, 'adminDestroy'])->name('bookings.destroy');
        Route::get('/users/{user}/bookings', [UserController::class, 'bookings'])->name('users.bookings');
        Route::resource('users', UserController::class);

        // Mail settings (SMTP / delivery config)
        Route::get('/mail-settings', [MailController::class, 'settings'])->name('mail.settings');
        Route::post('/mail-settings', [MailController::class, 'save'])
            ->name('mail.settings.save')
            ->middleware('throttle:5,1');
        Route::post('/mail-settings/test', [MailController::class, 'test'])
            ->name('mail.settings.test')
            ->middleware('throttle:3,1');
        Route::get('/mail-settings/status', [MailController::class, 'status'])->name('mail.settings.status');

        // Admin operator management
        Route::prefix('operators')->name('operators.')->group(function () {
            Route::get('/', [AdminOperatorController::class, 'index'])->name('index');
            Route::get('/pending', [AdminOperatorController::class, 'pending'])->name('pending');
            Route::patch('/{operator}/approve', [AdminOperatorController::class, 'approve'])->name('approve');
            Route::patch('/{operator}/reject', [AdminOperatorController::class, 'reject'])->name('reject');
            Route::patch('/{operator}/toggle-active', [AdminOperatorController::class, 'toggleActive'])->name('toggle');
            Route::get('/bookings', [AdminOperatorController::class, 'bookings'])->name('bookings');
            Route::patch('/bookings/{booking}/assign', [AdminOperatorController::class, 'assignTask'])->name('bookings.assign');
            Route::get('/documents/{document}', [AdminOperatorController::class, 'inspectDocument'])->name('documents.inspect');
            Route::patch('/documents/{document}/verify', [AdminOperatorController::class, 'verifyDocument'])->name('documents.verify');
        });

        // Admin contact submissions
        Route::prefix('contact-submissions')->name('contact-submissions.')->group(function () {
            Route::get('/', [AdminWorkspaceController::class, 'contactSubmissions'])->name('index');
            Route::get('/{submission}', [AdminWorkspaceController::class, 'contactSubmissionShow'])->name('show');
            Route::patch('/{submission}/status', [AdminWorkspaceController::class, 'contactSubmissionStatus'])->name('status');
        });
    });
});

// Operator portal routes
Route::prefix('operator')->name('operator.')->group(function () {
    Route::get('/login', [OperatorController::class, 'login'])->name('login');
    Route::post('/login', [OperatorController::class, 'authenticate'])->name('authenticate');
    Route::get('/register', [OperatorController::class, 'register'])->name('register');
    Route::post('/register', [OperatorController::class, 'store'])->name('store');
    Route::post('/logout', [OperatorController::class, 'logout'])->name('logout');

    Route::middleware('operator')->group(function () {
        Route::get('/dashboard', [OperatorController::class, 'dashboard'])->name('dashboard');
        Route::get('/tasks', [OperatorController::class, 'availableTasks'])->name('tasks');
        Route::post('/tasks/{booking}/assign', [OperatorController::class, 'assign'])->name('tasks.assign');
        Route::get('/tasks/{booking}', [OperatorController::class, 'task'])->name('task');
        Route::patch('/tasks/{booking}/status', [OperatorController::class, 'updateStatus'])->name('tasks.status');
        Route::patch('/tasks/{booking}/proof', [OperatorController::class, 'uploadProof'])->name('tasks.proof');
    });
});

require __DIR__.'/auth.php';
