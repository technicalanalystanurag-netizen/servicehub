# Route Inventory — ServiceHub Laravel Application

**Date:** 2026-12-11  
**Total Routes:** 98

## Route Groups

### 1. Public Routes (No Authentication Required)

| Route | Method | Controller | Name | Description |
|-------|--------|------------|------|-------------|
| `/` | GET | Closure | home | Landing page |
| `/services` | GET | PublicServiceController@index | services.catalog | Service catalog listing |
| `/services/{service}` | GET | PublicServiceController@show | services.show | Service detail page |
| `/services/{service}/apply` | GET | PublicServiceController@apply | services.apply | Service application form |
| `/services/{service}/apply` | POST | PublicServiceController@store | services.apply.store | Submit service application |
| `/pancard` | GET | PublicServiceController@pancard | services.pancard | PAN card service page |
| `/aadhar` | GET | PublicServiceController@aadhar | services.aadhar | Aadhar card service page |
| `/form-filling` | GET | PublicServiceController@formFilling | services.form-filling | Form filling service |
| `/printing` | GET | PublicServiceController@printing | services.printing | Printing service |
| `/photo-frame` | GET | PublicServiceController@photoFrame | services.photo-frame | Photo frame service |
| `/resume` | GET | PublicServiceController@resume | services.resume | Resume service |
| `/poster` | GET | PublicServiceController@poster | services.poster | Poster service |
| `/marriage-card` | GET | PublicServiceController@marriageCard | services.marriage-card | Marriage card service |
| `/allcard` | GET | PublicServiceController@allCard | services.allcard | All card service |
| `/online-form` | POST | PublicServiceController@onlineForm | services.online-form | Unified online form submission |
| `/custom-task` | GET | PublicServiceController@customTask | services.custom-task | Custom task page |
| `/custom-task` | POST | PublicServiceController@customTaskStore | services.custom-task.store | Custom task submission |
| `/track` | GET | PublicServiceController@track | orders.track | Order tracking page |

### 2. Authentication Routes (Guest Only)

| Route | Method | Controller | Name | Description |
|-------|--------|------------|------|-------------|
| `/register` | GET | RegisteredUserController@create | register | Registration form |
| `/register` | POST | RegisteredUserController@store | (unnamed) | Register user |
| `/login` | GET | AuthenticatedSessionController@create | login | Login form |
| `/login` | POST | AuthenticatedSessionController@store | (unnamed) | Login |
| `/logout` | POST | AuthenticatedSessionController@destroy | logout | Logout (auth required) |

### 3. Customer Routes (Auth Required — `auth` middleware)

| Route | Method | Controller | Name | Description |
|-------|--------|------------|------|-------------|
| `/dashboard` | GET | DashboardController | dashboard | Customer dashboard |
| `/profile` | GET | ProfilePhotoController@edit | profile.edit | Profile edit |
| `/profile/photo` | PATCH | ProfilePhotoController@update | profile.photo.update | Update profile photo |
| `/profile/photo` | DELETE | ProfilePhotoController@destroy | profile.photo.destroy | Delete profile photo |
| `/services` | Resource | ServiceController | services.* | Service management (CRUD except index/show) |
| `/bookings` | Resource | BookingController | bookings.* | Booking management (index, create, store, show) |
| `/bookings/{booking}/receipt` | PATCH | BookingController@reuploadReceipt | bookings.receipt.update | Reupload receipt |

### 4. Admin Routes (Auth + Admin Middleware)

| Route | Method | Controller | Name | Description |
|-------|--------|------------|------|-------------|
| `/admin/providers/performance` | GET | ProviderController@performance | admin.providers.performance | Provider performance |
| `/admin/providers` | Resource | ProviderController | admin.providers.* | Provider CRUD |
| `/admin/services` | Resource | ServiceController | admin.services.* | Service CRUD (except show) |
| `/admin/services/{service}/images/{image}` | DELETE | ServiceController@destroyImage | admin.services.images.destroy | Delete service image |
| `/admin/services/{service}/images/reorder` | PATCH | ServiceController@reorderImages | admin.services.images.reorder | Reorder service images |
| `/admin/bookings` | GET | BookingController@adminIndex | admin.bookings.index | Admin booking list |
| `/admin/bookings/{booking}` | GET | BookingController@adminShow | admin.bookings.show | Admin booking detail |
| `/admin/bookings/{booking}/status` | PATCH | BookingController@updateStatus | admin.bookings.update-status | Update booking status |
| `/admin/bookings/{booking}/payment` | PATCH | BookingController@reviewPayment | admin.bookings.review-payment | Review payment |
| `/admin/bookings/{booking}/proof` | PATCH | BookingController@reviewProof | admin.bookings.review-proof | Review proof |
| `/admin/bookings/{booking}` | DELETE | BookingController@adminDestroy | admin.bookings.destroy | Delete booking |
| `/admin/users/{user}/bookings` | GET | UserController@bookings | admin.users.bookings | User bookings |
| `/admin/users` | Resource | UserController | admin.users.* | User CRUD |
| `/admin/operators` | GET | AdminOperatorController@index | admin.operators.index | Operator list |
| `/admin/operators/pending` | GET | AdminOperatorController@pending | admin.operators.pending | Pending operators |
| `/admin/operators/{operator}/approve` | PATCH | AdminOperatorController@approve | admin.operators.approve | Approve operator |
| `/admin/operators/{operator}/reject` | PATCH | AdminOperatorController@reject | admin.operators.reject | Reject operator |
| `/admin/operators/{operator}/toggle-active` | PATCH | AdminOperatorController@toggleActive | admin.operators.toggle | Toggle operator active |
| `/admin/operators/bookings` | GET | AdminOperatorController@bookings | admin.operators.bookings | Operator bookings |
| `/admin/operators/bookings/{booking}/assign` | PATCH | AdminOperatorController@assignTask | admin.operators.bookings.assign | Assign task |
| `/admin/operators/documents/{document}` | GET | AdminOperatorController@inspectDocument | admin.operators.documents.inspect | Inspect document |
| `/admin/operators/documents/{document}/verify` | PATCH | AdminOperatorController@verifyDocument | admin.operators.documents.verify | Verify document |

### 5. Provider Routes (auth:provider middleware)

| Route | Method | Controller | Name | Description |
|-------|--------|------------|------|-------------|
| `/provider/login` | GET | ProviderSessionController@create | provider.login | Provider login form |
| `/provider/login` | POST | ProviderSessionController@store | provider.login.store | Provider login |
| `/provider/logout` | POST | ProviderSessionController@destroy | provider.logout | Provider logout |
| `/provider/dashboard` | GET | ProviderPortalController@dashboard | dashboard | Provider dashboard |
| `/provider/availability` | PATCH | ProviderPortalController@updateAvailability | availability.update | Update availability |
| `/provider/bookings` | GET | ProviderPortalController@bookings | provider.bookings.index | Provider bookings |
| `/provider/bookings/{booking}` | GET | ProviderPortalController@show | provider.bookings.show | Provider booking detail |
| `/provider/bookings/{booking}/accept` | PATCH | ProviderPortalController@accept | bookings.accept | Accept booking |
| `/provider/bookings/{booking}/reject` | PATCH | ProviderPortalController@reject | bookings.reject | Reject booking |
| `/provider/bookings/{booking}/status` | PATCH | ProviderPortalController@updateStatus | bookings.status.update | Update booking status |

### 6. Operator Routes (auth:operator middleware)

| Route | Method | Controller | Name | Description |
|-------|--------|------------|------|-------------|
| `/operator/login` | GET | OperatorController@login | operator.login | Operator login |
| `/operator/login` | POST | OperatorController@authenticate | operator.authenticate | Operator login submit |
| `/operator/register` | GET | OperatorController@register | operator.register | Operator registration |
| `/operator/register` | POST | OperatorController@store | operator.store | Operator register submit |
| `/operator/logout` | POST | OperatorController@logout | operator.logout | Operator logout |
| `/operator/dashboard` | GET | OperatorController@dashboard | dashboard | Operator dashboard |
| `/operator/tasks` | GET | OperatorController@availableTasks | tasks | Available tasks |
| `/operator/tasks/{booking}/assign` | POST | OperatorController@assign | tasks.assign | Assign task to self |
| `/operator/tasks/{booking}` | GET | OperatorController@task | task | Task detail |
| `/operator/tasks/{booking}/status` | PATCH | OperatorController@updateStatus | tasks.status | Update task status |
| `/operator/tasks/{booking}/proof` | PATCH | OperatorController@uploadProof | tasks.proof | Upload task proof |

### Route Coverage Analysis

| Category | Routes | Coverage Needed |
|----------|--------|-----------------|
| Public | ~16 | High — public facing |
| Auth | 4 | Medium |
| Customer | ~15 | High — core user flow |
| Admin | ~25 | High — administrative functions |
| Provider | ~10 | Medium |
| Operator | ~12 | Medium |

### Missing Routes / Gaps
- No explicit `/services/{service}/apply` GET form page separate from apply page — uses same route
- No dedicated `/bookings/{booking}/receipt` GET route for viewing receipt
- No dedicated payment processing route (payment status only)
- No email/notification sending routes (outgoing)
- No password reset routes (password reset not implemented)

### Security Considerations
- All admin routes protected by `admin` middleware
- All provider routes protected by `auth:provider` + `provider.active` middleware
- All operator routes protected by `operator` middleware
- All customer routes protected by `auth` middleware
- Public routes have no authentication — must validate input carefully
- CSRF protection enabled on all POST/PATCH/DELETE routes
