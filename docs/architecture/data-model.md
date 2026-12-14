# Data Model

## Entity Relationship Diagram

```
┌─────────────┐      ┌─────────────┐      ┌─────────────┐
│   users     │      │  services   │      │ categories  │
│-------------│      │-------------│      │-------------│
│ id          │      │ id          │      │ id          │
│ name        │      │ name        │      │ name        │
│ email       │      │ slug        │      │ slug        │
│ role        │──────│ category_id │──────│             │
│ password    │      │ price       │      │             │
│ is_admin    │      │ cafe_charge │      │             │
│ is_active   │      │ public_app  │      │             │
└─────────────┘      │ verification│      │             │
        │            │ status      │      │             │
        │            └─────────────┘      └─────────────┘
        │
        │ 1:M
        ▼
┌─────────────┐
│  bookings   │
│-------------│
│ id          │
│ user_id  ───┴────┐
│ service_id ───┐ │
│ tracking_code │ │
│ status        │ │
│ payment_status│ │
│ total_amount  │ │
│ booking_date  │ │
│ booking_time  │ │
│ notes         │ │
│ created_at    │ │
└─────────────┘ │ │
        │       │ │
        │ 1:M   │ │
        ▼       │ │
┌─────────────┐   │ │
│ documents   │   │ │
│-------------│   │ │
│ id          │   │ │
│ booking_id ───┘ │ │
│ document_type │   │ │
│ document_label│   │ │
│ file_path     │   │ │
│ file_size     │   │ │
│ mime_type     │   │ │
│ is_verified   │   │ │
│ created_at    │   │ │
└─────────────┘   │ │
        │         │ │
        │ 1:M     │ │
        ▼         │ │
┌─────────────┐   │ │
│ replacements│   │ │
│-------------│   │ │
│ id          │   │ │
│ booking_id ───┘ │ │
│ original_doc_id │ │ │
│ document_label  │ │ │
│ file_path       │ │ │
│ status          │ │ │
│ created_at      │ │ │
└─────────────┘   │ │ │
        │         │ │ │
        │ 1:M     │ │ │
        ▼         │ │ │
┌─────────────┐   │ │ │
│ replacements│   │ │ │
│-------------│   │ │ │
│ id          │   │ │ │
│ booking_id ───┘ │ │ │
│ operator_id   │ │ │ │
│ status        │ │ │ │
│ accepted_at   │ │ │ │
│ completed_at  │ │ │ │
│ created_at    │ │ │ │
└─────────────┘   │ │ │ │
        │         │ │ │ │
        │ 1:M     │ │ │ │
        ▼         │ │ │ │
┌─────────────┐   │ │ │ │
│ operators   │   │ │ │ │
│-------------│   │ │ │ │
│ id          │   │ │ │ │
│ name        │   │ │ │ │
│ email       │   │ │ │ │
│ phone       │   │ │ │ │
│ whatsapp_no │   │ │ │ │
│ specialization│   │ │ │ │
│ service_area│   │ │ │ │
│ skills      │   │ │ │ │
│ is_approved │   │ │ │ │
│ is_active   │   │ │ │ │
│ approved_at │   │ │ │ │
│ created_at  │   │ │ │ │
└─────────────┘   │ │ │ │
        │         │ │ │ │
        │ 1:M     │ │ │ │
        ▼         │ │ │ │
┌─────────────┐   │ │ │ │
│ settlements │   │ │ │ │
│-------------│   │ │ │ │
│ id          │   │ │ │ │
│ operator_id │───┘ │ │ │ │
│ reference_number│ │ │ │ │
│ gross_service_revenue│ │ │ │ │
│ operator_payable│   │ │ │ │ │
│ company_share   │   │ │ │ │ │
│ tax_liability   │   │ │ │ │ │
│ gateway_fees    │   │ │ │ │ │
│ net_collection  │   │ │ │ │ │
│ status          │   │ │ │ │ │
│ approved_at     │   │ │ │ │ │
│ processed_at    │   │ │ │ │ │
│ created_at      │   │ │ │ │ │
└─────────────┘   │ │ │ │ │
        │         │ │ │ │ │
        │ 1:M     │ │ │ │ │
        ▼         │ │ │ │ │
┌─────────────┐   │ │ │ │ │
│ settlements │   │ │ │ │ │
│-------------│   │ │ │ │ │
│ id          │   │ │ │ │ │
│ batch_id    │───┘ │ │ │ │ │
│ booking_id  │───┘ │ │ │ │ │
│ operator_id │─────┘ │ │ │ │ │
│ cafe_charge │   │ │ │ │ │ │
│ operator_earning│   │ │ │ │ │ │
│ company_share │   │ │ │ │ │ │
│ commission_basis│   │ │ │ │ │ │
│ commission_value│   │ │ │ │ │ │
│ created_at    │   │ │ │ │ │ │
└─────────────┘   │ │ │ │ │ │
        │         │ │ │ │ │ │
        │ 1:M     │ │ │ │ │ │
        ▼         │ │ │ │ │ │
┌─────────────┐   │ │ │ │ │ │
│ ledger_entries│   │ │ │ │ │ │
│-------------│   │ │ │ │ │ │
│ id          │   │ │ │ │ │ │
│ entry_type  │───┘ │ │ │ │ │ │
│ booking_id  │───┘ │ │ │ │ │ │
│ quotation_id│───┘ │ │ │ │ │ │
│ settlement_id │───┘ │ │ │ │ │ │
│ operator_id │───┘ │ │ │ │ │ │
│ customer_id │───┘ │ │ │ │ │ │
│ amount        │   │ │ │ │ │ │ │
│ currency      │   │ │ │ │ │ │ │
│ direction     │   │ │ │ │ │ │ │
│ description   │   │ │ │ │ │ │ │
│ reference     │   │ │ │ │ │ │ │
│ recorded_at   │   │ │ │ │ │ │ │
│ recorded_by   │───┘ │ │ │ │ │ │ │
│ created_at    │   │ │ │ │ │ │ │
└─────────────┘   │ │ │ │ │ │ │
        │         │ │ │ │ │ │ │
        │ 1:M     │ │ │ │ │ │ │
        ▼         │ │ │ │ │ │ │
┌─────────────┐   │ │ │ │ │ │ │
│ status_hist │   │ │ │ │ │ │ │
│-------------│   │ │ │ │ │ │ │
│ id          │   │ │ │ │ │ │ │
│ booking_id  │───┘ │ │ │ │ │ │ │
│ from_status │   │ │ │ │ │ │ │
│ to_status   │───┘ │ │ │ │ │ │ │
│ actor_type  │───┘ │ │ │ │ │ │ │
│ actor_id    │───┘ │ │ │ │ │ │ │
│ actor_name  │───┘ │ │ │ │ │ │ │
│ note        │   │ │ │ │ │ │ │ │
│ created_at  │   │ │ │ │ │ │ │ │
└─────────────┘   │ │ │ │ │ │ │ │
        │         │ │ │ │ │ │ │ │
        │ 1:M     │ │ │ │ │ │ │ │
        ▼         │ │ │ │ │ │ │ │
┌─────────────┐   │ │ │ │ │ │ │ │
│ sla_events  │   │ │ │ │ │ │ │ │
│-------------│   │ │ │ │ │ │ │ │
│ id          │   │ │ │ │ │ │ │ │
│ booking_id  │───┘ │ │ │ │ │ │ │ │
│ event_type  │───┘ │ │ │ │ │ │ │ │
│ stage       │───┘ │ │ │ │ │ │ │ │ │
│ occurred_at │   │ │ │ │ │ │ │ │ │
│ due_at      │───┘ │ │ │ │ │ │ │ │ │
│ is_breached │───┘ │ │ │ │ │ │ │ │ │
│ breached_at │───┘ │ │ │ │ │ │ │ │ │
│ duration_min  │───┘ │ │ │ │ │ │ │ │ │ │
│ sla_minutes   │───┘ │ │ │ │ │ │ │ │ │ │ │
│ notes       │   │ │ │ │ │ │ │ │ │ │ │
│ created_at  │   │ │ │ │ │ │ │ │ │ │ │ │
└─────────────┘   │ │ │ │ │ │ │ │ │ │ │ │ │
```

## Key Models

### Booking
Central model representing a service booking request.

**Key Fields:**
- `tracking_code` - Unique tracking code (TDP-XXXX-XXXX format)
- `status` - Current booking status
- `payment_status` - Payment status (separate from booking status)
- `total_amount` - Total amount in INR
- `receipt_path` - Path to uploaded receipt

**Relationships:**
- Belongs to User (customer)
- Belongs to Service
- Belongs to Provider (optional)
- Has many BookingDocuments
- Has many OperatorBookings
- Has many Receipts
- Has many BookingStatusHistories
- Has many SlaEvents
- Has many Refunds
- Has many BusinessLedgerEntries

### Service
Represents a service offering in the marketplace.

**Key Fields:**
- `name` - Service name
- `slug` - URL-friendly slug
- `category_id` - Foreign key to ServiceCategory
- `price` - Base price
- `cafe_service_charge` - Digital Cafe service charge
- `cafe_charge_approved_at` - Approval timestamp
- `government_fee` - Government fee amount
- `tax_amount` - Tax amount
- `request_mode` - `standard` or `manual_quote`
- `pricing_type` - `fixed` or `manual_quote`
- `is_active` - Whether service is active
- `public_approved_at` - Public approval timestamp
- `verification_status` - Verification status

**Key Methods:**
- `isPubliclyAvailable()` - Check if service is publicly available
- `hasApprovedCafeCharge()` - Check if cafe charge is approved
- `hasVerifiedGovernmentFee()` - Check if government fee is verified
- `requiresManualQuote()` - Check if manual quote required
- `totalPayable()` - Calculate total payable amount
- `calculatePricing()` - Calculate full pricing breakdown
- `calculateOperatorEarning()` - Calculate operator earning
- `getAdminPricingSummary()` - Get admin pricing summary
- `allowsDiscount()` - Check if discounts are allowed

### BookingObserver
Listens to Booking model events and triggers side effects.

**Events Handled:**
- `created` - Log creation, auto-create quotation for fixed-price services, record SLA event
- `updated` - Log status changes, record SLA events for status transitions

### BookingTransitionService
Manages booking status transitions with validation.

**Valid Transitions:**
- `pending` → `under_review`, `approved`, `rejected`, `cancelled`
- `under_review` → `approved`, `rejected`, `cancelled`
- `approved` → `cancelled`, `completed`
- `rejected` → `pending`
- `cancelled` → `pending`

### PaymentTransitionService
Manages payment status transitions with validation.

**Valid Transitions:**
- `not_required` → `created`
- `created` → `pending`, `cancelled`, `failed`
- `pending` → `processing`, `paid`, `failed`, `cancelled`
- `processing` → `paid`, `failed`, `cancelled`
- `paid` → `partially_refunded`, `refunded`, `reconciliation_required`
- `failed` → `created`, `cancelled`
- `cancelled` → `created`
- `partially_refunded` → `refunded`, `reconciliation_required`
- `refunded` → `reconciliation_required`
- `reconciliation_required` → `paid`, `failed`, `refunded`

### QuotationTransitionService
Manages quotation status transitions with validation.

**Valid Transitions:**
- `not_required` → `draft`
- `draft` → `sent`, `cancelled`
- `sent` → `accepted`, `declined`, `expired`, `cancelled`
- `accepted` → (terminal)
- `declined` → `draft`
- `expired` → `draft`
- `cancelled` → `draft`

### WorkTransitionService
Manages work status transitions with operator role validation.

**Valid Transitions:**
- `not_assigned` → `assigned` (admin only)
- `assigned` → `accepted`, `not_assigned` (operator/admin)
- `accepted` → `in_progress`, `needs_info` (operator only)
- `in_progress` → `completion_review`, `needs_info` (operator only)
- `needs_info` → `in_progress`, `accepted` (operator/admin)
- `completion_review` → `correction_requested`, `delivered` (operator/admin)
- `correction_requested` → `in_progress`, `completion_review` (operator only)
- `delivered` → `closed` (admin only)
- `closed` → (terminal)

### RefundTransitionService
Manages refund status transitions with validation.

**Valid Transitions:**
- `not_applicable` → `requested`
- `requested` → `under_review`, `rejected`
- `under_review` → `approved`, `rejected`
- `approved` → `processing`, `rejected`
- `processing` → `partially_refunded`, `refunded`, `failed`
- `partially_refunded` → `refunded`, `failed`
- `refunded` → (terminal)
- `rejected` → `requested`
- `failed` → `processing`, `rejected`

### SettlementTransitionService
Manages settlement status transitions with validation.

**Valid Transitions:**
- `not_eligible` → `pending_review`
- `pending_review` → `approved`, `reversed`
- `approved` → `processing`, `reversed`
- `processing` → `paid`, `failed`, `reversed`
- `paid` → `reversed`
- `failed` → `processing`, `reversed`
- `reversed` → `pending_review`

### SlaService
Tracks Service Level Agreements for booking milestones.

**SLA Events:**
- `request_received` - Booking created
- `admin_reviewed` - Admin review completed
- `quotation_sent` - Quotation sent to customer
- `quotation_accepted` - Customer accepted quotation
- `payment_confirmed` - Payment confirmed
- `operator_assigned` - Operator assigned
- `operator_accepted` - Operator accepted assignment
- `processing_started` - Operator started work
- `proof_submitted` - Operator submitted proof
- `admin_reviewed` - Admin reviewed proof
- `completed` - Work completed
- `delivered` - Result delivered to customer

**SLA Durations (configurable per service):**
- `request_received`: 60 minutes
- `admin_reviewed`: 240 minutes
- `quotation_sent`: 1440 minutes (24 hours)
- `quotation_accepted`: 2880 minutes (48 hours)
- `payment_confirmed`: 1440 minutes (24 hours)
- `operator_assigned`: 240 minutes
- `operator_accepted`: 240 minutes
- `processing_started`: 480 minutes (8 hours)
- `proof_submitted`: 1440 minutes (24 hours)
- `admin_reviewed`: 240 minutes
- `completed`: 480 minutes (8 hours)
- `delivered`: 240 minutes

### PricingCalculationService
Calculates pricing breakdown for services.

**Calculation Formula:**
```
subtotal = government_fee + cafe_service_charge + additional_charges - discount
tax_amount = subtotal * tax_rate / 100 (if exclusive tax)
total_payable = subtotal + tax_amount
```

**Calculation Methods:**
- `calculatePricing()` - Full pricing breakdown
- `calculateOperatorEarning()` - Calculate operator earning
- `getAdminPricingSummary()` - Admin pricing summary
- `calculateFromQuotation()` - Calculate from quotation snapshot

### TaxCalculationService
Handles tax calculations with jurisdiction support.

**Tax Treatment Types:**
- `inclusive` - Tax included in price
- `exclusive` - Tax added on top
- `not_applicable` - No tax

**Calculation Methods:**
- `calculateTax()` - Calculate tax amount
- `calculateTotalWithTax()` - Calculate total with tax
- `isTaxComplete()` - Check if tax configuration is complete
- `getTaxDescription()` - Get human-readable description

### ReceiptService
Handles receipt generation and storage.

**Methods:**
- `generateReceipt()` - Generate PDF receipt
- `generateAndStoreReceipt()` - Generate and store receipt (idempotent)
- `getReceiptStream()` - Get receipt as stream
- `getReceiptHtml()` - Get receipt HTML for preview

### ReceiptController
Handles receipt preview, download, and stream endpoints.

**Endpoints:**
- `GET /bookings/{booking}/receipt/preview`
- `GET /bookings/{booking}/receipt/download`
- `GET /bookings/{booking}/receipt/stream`
- `POST /bookings/{booking}/receipt/generate`

## Security Architecture

### Authentication Guards
1. **web** - Default web guard for customers
2. **provider** - Separate guard for providers
3. **operator** - Session-based authentication for operators

### Authorization Policies
- All actions are authorized via middleware and controller checks
- Admin can access all resources
- Customers can only access their own resources
- Operators can only access their assigned bookings
- Providers can only access their assigned bookings

### Security Headers
- Content Security Policy
- Strict Transport Security
- X-Frame-Options: DENY
- X-Content-Type-Options: nosniff
- Referrer-Policy: strict-origin-when-cross-origin
- Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()

### File Storage
- Documents stored in encrypted storage (`documents_encrypted` disk)
- Signed URLs for document access
- Signed URL revocation enforcement
- Cross-user access prevention

## Error Handling

### Error Response Format
```json
{
  "error": "Error message"
}
```

### Common Error Codes
- 400 - Bad Request (validation errors)
- 401 - Unauthorized (authentication required)
- 403 - Forbidden (authorization failed)
- 404 - Not Found (resource not found)
- 409 - Conflict (business logic error)
- 422 - Unprocessable Entity (validation errors)
- 429 - Too Many Requests (rate limiting)
- 500 - Internal Server Error

### Logging
- All security-relevant events logged
- All state transitions logged via AuditLogger
- Error logging with stack traces
- Performance logging for slow queries

## Testing Strategy

### Test Coverage
- Unit tests for services
- Feature tests for controllers
- E2E tests for critical user flows

### Test Categories
1. **Unit Tests** - Test individual components in isolation
2. **Feature Tests** - Test complete workflows
3. **E2E Tests** - Test complete user journeys (Playwright)

### Test Coverage Targets
- Controllers: 90%+
- Services: 95%+
- Models: 90%+
- Overall: 80%+

## Performance Considerations

### Database Optimization
- Proper indexing on foreign keys and frequently queried columns
- Eager loading to prevent N+1 queries
- Query optimization for dashboard queries

### Caching
- Cache service data where appropriate
- Cache dashboard statistics
- Cache frequently accessed data

### Queue Processing
- Email notifications queued
- Document processing queued
- Report generation queued

## Deployment

### Environment Requirements
- PHP 8.3+
- Laravel 12
- SQLite or MySQL database
- Redis (for cache, session, queue)
- Cashfree PG SDK
- Composer dependencies

### Environment Variables
Required environment variables:
- `APP_ENV`
- `APP_KEY`
- `APP_DEBUG`
- `APP_URL`
- `DB_CONNECTION`
- `DB_DATABASE`
- `CACHE_STORE`
- `SESSION_DRIVER`
- `QUEUE_CONNECTION`
- `CASHREE_CLIENT_ID`
- `CASHREE_CLIENT_SECRET`
- `MAIL_MAILER`
- `MAIL_HOST`
- `MAIL_PORT`
- `MAIL_USERNAME`
- `MAIL_PASSWORD`
- `MAIL_FROM_ADDRESS`

### Deployment Steps
1. Clone repository
2. Run `composer install`
3. Run `php artisan migrate`
4. Run `php artisan db:seed`
5. Configure `.env`
6. Configure web server (Apache/Nginx)
7. Configure queue worker
8. Start queue worker: `php artisan queue:work`
