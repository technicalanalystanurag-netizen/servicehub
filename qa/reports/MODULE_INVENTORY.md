# Module Inventory — ServiceHub Laravel Application

**Date:** 2026-12-11

## Models

| Model | File | Fillable Fields | Relationships | Status |
|-------|------|-----------------|---------------|--------|
| User | app/Models/User.php | name, email, password, role, profile_photo_path | bookings (hasMany) | ✅ Complete |
| Service | app/Models/Service.php | name, hindi_name, slug, category_id, provider_id, description, document_checklist, price, is_featured, is_active, duration | category (belongsTo), provider (belongsTo), bookings (hasMany), images (hasMany) | ✅ Complete |
| ServiceCategory | app/Models/ServiceCategory.php | name, hindi_name, slug, emoji, description, is_active, sort_order | services (hasMany) | ✅ Complete |
| ServiceImage | app/Models/ServiceImage.php | — | — | ⚠️ Partially defined |
| Booking | app/Models/Booking.php | user_id, customer_name, whatsapp_number, service_id, provider_id, tracking_code, receipt_number, total_amount, payment_method, booking_date, booking_time, notes, customer_notes, operator_notes, admin_notes, status, receipt_path, payment_status, payment_reviewed_at, payment_review_note, provider_note, proof_image, proof_status, proof_review_note, proof_submitted_at, proof_reviewed_at, provider_responded_at, completed_at, whatsapp_notified | user (belongsTo), service (belongsTo), provider (belongsTo), documents (hasMany), operatorAssignments (hasMany) | ✅ Complete |
| BookingDocument | app/Models/BookingDocument.php | booking_id, document_type, document_label, file_path, original_name, mime_type, file_size, is_verified, verification_note | booking (belongsTo) | ✅ Complete |
| Operator | app/Models/Operator.php | name, email, phone, whatsapp_number, specialization, password, avatar, is_approved, is_active, approved_at, approved_by, approval_notes | bookings (hasMany via OperatorBooking), approver (belongsTo User) | ✅ Complete |
| OperatorBooking | app/Models/OperatorBooking.php | booking_id, operator_id, status, operator_remarks, accepted_at, completed_at | booking (belongsTo), operator (belongsTo) | ✅ Complete |
| Provider | app/Models/Provider.php | — | — | ⚠️ Partially defined |

## Controllers

| Controller | File | Methods | Routes | Status |
|------------|------|-----------|--------|--------|
| PublicServiceController | app/Http/Controllers/PublicServiceController.php | index, show, apply, store, onlineForm, customTask, customTaskStore, track, pancard, aadhar, formFilling, printing, photoFrame, resume, poster, marriageCard, allCard | 22 routes | ✅ Complete |
| BookingController | app/Http/Controllers/BookingController.php | index, create, store, show, reuploadReceipt, adminIndex, adminShow, updateStatus, reviewPayment, reviewProof, adminDestroy | ~14 routes | ✅ Complete |
| ServiceController | app/Http/Controllers/ServiceController.php | index, create, store, show, edit, update, destroy, destroyImage, reorderImages | ~11 routes | ✅ Complete |
| DashboardController | app/Http/Controllers/DashboardController.php | — | dashboard | ⚠️ Partially defined |
| AdminOperatorController | app/Http/Controllers/AdminOperatorController.php | index, pending, approve, reject, toggleActive, bookings, assignTask, inspectDocument, verifyDocument | 10 routes | ✅ Complete |
| OperatorController | app/Http/Controllers/OperatorController.php | login, authenticate, register, store, logout, dashboard, availableTasks, assign, task, updateStatus, uploadProof | 12 routes | ✅ Complete |
| Admin\UserController | app/Http/Controllers/Admin/UserController.php | index, store, create, show, edit, update, destroy, bookings | ~9 routes | ✅ Complete |
| Admin\ProviderController | app/Http/Controllers/Admin/ProviderController.php | index, store, create, show, edit, update, destroy, performance | ~9 routes | ✅ Complete |
| Provider\Auth\ProviderSessionController | app/Http/Controllers/Provider/Auth/ProviderSessionController.php | create, store, destroy | 3 routes | ✅ Complete |
| Provider\ProviderPortalController | app/Http/Controllers/Provider/ProviderPortalController.php | dashboard, updateAvailability, bookings, show, accept, reject, updateStatus | 7 routes | ✅ Complete |
| ProfilePhotoController | app/Http/Controllers/ProfilePhotoController.php | edit, update, destroy | 3 routes | ✅ Complete |

## Middleware

| Middleware | File | Purpose |
|------------|------|---------|
| AdminMiddleware | app/Http/Middleware/AdminMiddleware.php | Restricts to admin role users |
| ActiveProviderMiddleware | app/Http/Middleware/ActiveProviderMiddleware.php | Restricts to active providers |
| OperatorMiddleware | app/Http/Middleware/OperatorMiddleware.php | Restricts to authenticated operators |

## Views (Blade Templates)

### Layouts
| File | Purpose |
|------|---------|
| resources/views/layouts/app.blade.php | Main layout with sidebar, mobile menu, toast notifications |
| resources/views/layouts/provider.blade.php | Provider portal layout |

### Public Views
| File | Purpose |
|------|---------|
| resources/views/welcome.blade.php | Landing page |
| resources/views/services/catalog.blade.php | Service catalog listing |
| resources/views/services/show.blade.php | Individual service detail |
| resources/views/services/aadhar.blade.php | Aadhar card service page |
| resources/views/services/allcard.blade.php | All card service page |
| resources/views/services/form-filling.blade.php | Form filling service page |
| resources/views/services/marriage-card.blade.php | Marriage card service page |
| resources/views/services/pancard.blade.php | PAN card service page |
| resources/views/services/photo-frame.blade.php | Photo frame service page |
| resources/views/services/poster.blade.php | Poster service page |
| resources/views/services/printing.blade.php | Printing service page |
| resources/views/services/resume.blade.php | Resume service page |
| resources/views/bookings/apply.blade.php | Service application form |

### Customer Views
| File | Purpose |
|------|---------|
| resources/views/dashboard.blade.php | Customer dashboard |
| resources/views/bookings/index.blade.php | Customer bookings list |
| resources/views/bookings/create.blade.php | Create booking form |
| resources/views/bookings/show.blade.php | Booking detail |
| resources/views/profile/edit.blade.php | Profile edit |

### Admin Views
| File | Purpose |
|------|---------|
| resources/views/admin/bookings/index.blade.php | Admin bookings list |
| resources/views/admin/operators/index.blade.php | Operator list |
| resources/views/admin/operators/pending.blade.php | Pending operators list |
| resources/views/admin/operators/document-inspect.blade.php | Document inspection |
| resources/views/admin/providers/*.blade.php | Provider management (7 files) |
| resources/views/admin/users/*.blade.php | User management (7 files) |

### Operator Views
| File | Purpose |
|------|---------|
| resources/views/operator/layout.blade.php | Operator layout |
| resources/views/operator/dashboard.blade.php | Operator dashboard |
| resources/views/operator/available.blade.php | Available tasks |
| resources/views/operator/task.blade.php | Task detail |
| resources/views/operator/auth/login.blade.php | Operator login |
| resources/views/operator/auth/register.blade.php | Operator registration |

### Provider Views
| File | Purpose |
|------|---------|
| resources/views/provider/dashboard.blade.php | Provider dashboard |
| resources/views/provider/bookings/index.blade.php | Provider bookings |
| resources/views/provider/bookings/show.blade.php | Provider booking detail |
| resources/views/provider/auth/login.blade.php | Provider login |

### Components
| File | Purpose |
|------|---------|
| resources/views/components/ink-button.blade.php | Ink button component |
| resources/views/components/ink-card.blade.php | Ink card component |
| resources/views/components/ink-input.blade.php | Ink input component |
| resources/views/components/ink-select.blade.php | Ink select component |
| resources/views/components/category-pill.blade.php | Category pill component |
| resources/views/components/faq-accordion.blade.php | FAQ accordion component |
| resources/views/components/notice-pill.blade.php | Notice pill component |
| resources/views/components/receipt-slip.blade.php | Receipt slip component |
| resources/views/components/stats-row.blade.php | Stats row component |
| resources/views/components/status-badge.blade.php | Status badge component |
| resources/views/components/track-pill.blade.php | Track pill component |
| resources/views/components/trust-badge.blade.php | Trust badge component |

### Partials
| File | Purpose |
|------|---------|
| resources/views/partials/ink-components.blade.php | Ink component definitions |
| resources/views/partials/footer.blade.php | Footer |
| resources/views/partials/flash.blade.php | Flash messages |
| resources/views/partials/receipt-upload-preview.blade.php | Receipt upload preview |

### Missing Views (Routes Exist But No View)
| Route | View File | Status |
|-------|-----------|--------|
| admin.operators.documents.inspect | resources/views/admin/operators/document-inspect.blade.php | ✅ Created |
| operator.dashboard | resources/views/operator/dashboard.blade.php | ✅ Exists |
| operator.availableTasks | resources/views/operator/available.blade.php | ✅ Exists |
| operator.task | resources/views/operator/task.blade.php | ✅ Exists |

### Missing Components
- No dedicated booking confirmation view
- No dedicated payment confirmation view
- No dedicated operator assignment view
- No dedicated provider registration view
