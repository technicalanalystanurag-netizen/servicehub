# ServiceHub — UI Redesign Inventory

**Project:** C:\Users\LENOVO\Desktop\AI\servicehub
**Stack:** Laravel 12 + Blade + Tailwind CSS 4 + Vite 7
**Audit date:** 2026-12-12

## 1. Application Roles
| Role | Guard | Auth mechanism |
|------|-------|----------------|
| Guest | — | Public browsing |
| Customer | `auth` (web) | Laravel Breeze session |
| Admin | `auth` + `admin` middleware | Laravel Breeze session |
| Provider | `auth:provider` + `provider.active` | Custom provider session |
| Operator | session-based `operator` middleware | Custom session (OperatorController) |

## 2. Public / Customer Screens
| Screen | Route name | URL | Controller | View |
|--------|-----------|-----|------------|------|
| Home (landing) | `home` | `/` | closure → `welcome` or redirect dashboard | `welcome.blade.php` |
| Service catalog | `services.catalog` | `/services` | `PublicServiceController@index` | `services/catalog.blade.php` |
| Service detail | `services.show` | `/services/{service:slug}` | `PublicServiceController@show` | `services/show.blade.php` |
| Service apply | `services.apply` / `services.apply.store` | `/services/{service}/apply` | `PublicServiceController@apply/store` | `bookings/apply.blade.php` |
| Custom task | `services.custom-task` / `.store` | `/custom-task` | `PublicServiceController@customTask/store` | `services/custom-task.blade.php` |
| Order tracking | `orders.track` | `/track` | `PublicServiceController@track` | `orders/track.blade.php` |
| Individual service pages | `services.pancard`, `services.aadhar`, `services.form-filling`, `services.printing`, `services.photo-frame`, `services.resume`, `services.poster`, `services.marriage-card`, `services.allcard` | `/{slug}` | `PublicServiceController` | `services/{slug}.blade.php` |
| Unified online form | `services.online-form` | `POST /online-form` | `PublicServiceController@onlineForm` | — |
| Login | `login` | `/login` | `Auth\AuthenticatedSessionController` | `auth/login.blade.php` |
| Register | `register` | `/register` | `Auth\RegisteredUserController` | `auth/register.blade.php` |

## 3. Customer (auth) Screens
| Screen | Route name | URL | Controller | View |
|--------|-----------|-----|------------|------|
| Dashboard | `dashboard` | `/dashboard` | `DashboardController` | `dashboard.blade.php` |
| Profile edit | `profile.edit` | `/profile` | `ProfilePhotoController@edit` | `profile/edit.blade.php` |
| Profile photo update/destroy | `profile.photo.update/destroy` | `PATCH/DELETE /profile/photo` | `ProfilePhotoController` | — |
| Services CRUD (auth) | `services.*` | `/services/...` | `ServiceController` | `services/index,create,edit,form` |
| Bookings index/create/store/show | `bookings.*` | `/bookings/...` | `BookingController` | `bookings/index,create,show` |
| Receipt reupload | `bookings.receipt.update` | `PATCH /bookings/{booking}/receipt` | `BookingController@reuploadReceipt` | — |

## 4. Admin Screens (auth + admin)
| Screen | Route name | URL | Controller | View |
|--------|-----------|-----|------------|------|
| Admin bookings index/show | `admin.bookings.index/show` | `/admin/bookings` | `BookingController@adminIndex/adminShow` | `admin/bookings/index,show` |
| Booking status update | `admin.bookings.update-status` | PATCH | `BookingController@updateStatus` | — |
| Payment review | `admin.bookings.review-payment` | PATCH | `BookingController@reviewPayment` | — |
| Proof review | `admin.bookings.review-proof` | PATCH | `BookingController@reviewProof` | — |
| Booking destroy | `admin.bookings.destroy` | DELETE | `BookingController@adminDestroy` | — |
| Users CRUD | `admin.users.*` | `/admin/users` | `Admin\UserController` | `admin/users/*` |
| User bookings | `admin.users.bookings` | `/admin/users/{user}/bookings` | `UserController@bookings` | `admin/users/bookings.blade.php` |
| Services CRUD (admin) | `admin.services.*` | `/admin/services` | `ServiceController` | `services/index,create,edit` |
| Service image destroy/reorder | `admin.services.images.*` | — | `ServiceController` | — |
| Providers CRUD | `admin.providers.*` | `/admin/providers` | `Admin\ProviderController` | `admin/providers/*` |
| Provider performance | `admin.providers.performance` | `/admin/providers/performance` | `ProviderController@performance` | `admin/providers/performance.blade.php` |
| Operators index/pending | `admin.operators.index/pending` | `/admin/operators` | `AdminOperatorController` | `admin/operators/index,pending` |
| Operator approve/reject/toggle | `admin.operators.approve/reject/toggle` | PATCH | `AdminOperatorController` | — |
| Operator bookings list | `admin.operators.bookings` | `/admin/operators/bookings` | `AdminOperatorController@bookings` | — |
| Operator task assign | `admin.operators.bookings.assign` | PATCH | `AdminOperatorController@assignTask` | — |
| Document inspect/verify | `admin.operators.documents.inspect/verify` | — | `AdminOperatorController` | `admin/operators/document-inspect.blade.php` |

## 5. Provider Portal Screens
| Screen | Route name | URL | Controller | View |
|--------|-----------|-----|------------|------|
| Provider login/logout | `provider.login/store`, `provider.logout` | `/provider/login` | `Provider\Auth\ProviderSessionController` | `provider/auth/login.blade.php` |
| Provider dashboard | `provider.dashboard` | `/provider/dashboard` | `ProviderPortalController@dashboard` | `provider/dashboard.blade.php` |
| Availability update | `provider.availability.update` | PATCH | `ProviderPortalController@updateAvailability` | — |
| Provider bookings index/show | `provider.bookings.index/show` | `/provider/bookings` | `ProviderPortalController` | `provider/bookings/index,show` |
| Accept/reject booking | `provider.bookings.accept/reject` | PATCH | `ProviderPortalController` | — |
| Status update | `provider.bookings.status.update` | PATCH | `ProviderPortalController@updateStatus` | — |

## 6. Operator Portal Screens
| Screen | Route name | URL | Controller | View |
|--------|-----------|-----|------------|------|
| Operator login/register | `operator.login/authenticate`, `operator.register/store` | `/operator/login`, `/operator/register` | `OperatorController` | `operator/auth/login,register` |
| Operator logout | `operator.logout` | POST | `OperatorController@logout` | — |
| Operator dashboard | `operator.dashboard` | `/operator/dashboard` | `OperatorController@dashboard` | `operator/dashboard.blade.php` |
| Available tasks | `operator.tasks` | `/operator/tasks` | `OperatorController@availableTasks` | `operator/available.blade.php` |
| Task assign | `operator.tasks.assign` | POST | `OperatorController@assign` | — |
| Task detail | `operator.task` | `/operator/tasks/{booking}` | `OperatorController@task` | `operator/task.blade.php` |
| Task status update | `operator.tasks.status` | PATCH | `OperatorController@updateStatus` | — |
| Proof upload | `operator.tasks.proof` | PATCH | `OperatorController@uploadProof` | — |

## 7. Layouts & Partials
| File | Purpose |
|------|---------|
| `layouts/app.blade.php` | Main layout (admin/provider/customer branches) |
| `layouts/provider.blade.php` | Provider-specific layout |
| `operator/layout.blade.php` | Operator portal layout |
| `partials/footer.blade.php` | Shared footer |
| `partials/flash.blade.php` | Flash messages |
| `partials/ink-components.blade.php` | Reusable ink components + mobile drawer |
| `partials/receipt-upload-preview.blade.php` | Receipt preview partial |

## 8. Reusable Blade Components (resources/views/components)
avatar, category-pill, doc-slot, faq-accordion, ink-button, ink-card, ink-input, ink-select, notice-pill, receipt-slip, stats-row, status-badge, track-pill, trust-badge.

## 9. Key JavaScript Contracts (must preserve)
- `handleHomepageQuickTrack`, `filterCitizenServices`, `filterAndScrollToCategory`, `handleCitizenServicesSearch`, `clearCitizenServicesSearch`
- `openTaskModal/closeTaskModal`, `openTrackModal/closeTrackModal`, `handleTrackSubmit`
- `handleCustomTaskSubmit`, `handleMobileCustomSubmit`, `stageMobileCustomFile`, `renderMobileStagedFiles`, `removeMobileStagedFile`, `clearMobileCustomStagedFiles`, `handleDedicatedDocSlotUpload`, `triggerMobileCustomFileInput`, `handleMobileCustomFileStaging`
- `handleDocSlotUpload`, `focusHeroCustomInput`
- Modal IDs: `trackModal`, `trackCodeInput`, `taskModal`, `taskModalContent`, `mobileCustomTaskInput`, `mobileCustomApplicantName`, `mobileCustomApplicantPhone`, `mobileCustomFileInput`, `mobileCustomStagedFilesContainer/List/Badge`, `citizenServicesSearchInputMobile`, `mobileSearchClearBtn`, `mobileSearchResultsContainer/List/Badge`, `mobileCategoryCardsList`, `mobileCategoryPillsBar`, `homepageQuickTrackInput`, `mobileDocSlotsList`, `heroCustomTaskInput`
- Slideshow: `[data-slideshow]`, `[data-slide]`, `[data-indicator]`, `[data-prev]`, `[data-next]`

## 10. Database / Models (must not change)
Models: User, Service, ServiceCategory, ServiceImage, Booking, BookingDocument, Provider, Operator, OperatorBooking.
Relationships and migrations are out of scope for visual changes.

## 11. Redesign Status
- Homepage: in progress (this phase)
- Other screens: pending (documented in UI_REDESIGN_PROGRESS.md)
