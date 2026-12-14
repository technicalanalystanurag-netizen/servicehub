# API Reference

## Authentication

### Authentication Endpoints

#### POST /login
Authenticate a customer user.

**Request Body:**
```json
{
  "email": "string",
  "password": "string"
}
```

**Response:**
```json
{
  "user": { "id": 1, "name": "string", "email": "string" },
  "token": "string"
}
```

#### POST /register
Register a new customer.

**Request Body:**
```json
{
  "name": "string",
  "email": "string",
  "password": "string",
  "password_confirmation": "string"
}
```

#### POST /logout
Logout the authenticated user.

### Authentication Middleware
- `auth` - Requires authenticated user
- `verified` - Requires verified email
- `admin` - Requires admin role
- `provider.active` - Requires active provider
- `operator` - Requires operator session

---

## Booking API

### Booking Endpoints

#### GET /bookings
List all bookings for the authenticated user.

**Query Parameters:**
- `status` - Filter by status
- `q` - Search query

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "tracking_code": "TDP-XXXX-XXXX",
      "service": { "id": 1, "name": "PAN Card Service" },
      "status": "pending",
      "payment_status": "pending_review",
      "total_amount": 100.00,
      "created_at": "2026-12-14T08:00:00Z"
    }
  ],
  "links": { ... },
  "meta": { ... }
}
```

#### POST /bookings
Create a new booking.

**Request Body:**
```json
{
  "service_id": 1,
  "booking_date": "2026-12-20",
  "booking_time": "10:30",
  "notes": "Optional notes",
  "receipt": "file"
}
```

**Response:**
```json
{
  "id": 1,
  "tracking_code": "TDP-XXXX-XXXX",
  "status": "pending",
  "payment_status": "pending_review",
  "total_amount": 100.00
}
```

#### GET /bookings/{booking}
Get a specific booking.

**Response:**
```json
{
  "id": 1,
  "tracking_code": "TDP-XXXX-XXXX",
  "service": { "id": 1, "name": "PAN Card Service" },
  "customer": { "id": 1, "name": "John Doe" },
  "status": "pending",
  "payment_status": "pending_review",
  "total_amount": 100.00,
  "receipt_path": "receipts/123.pdf",
  "documents": [...],
  "created_at": "2026-12-14T08:00:00Z"
}
```

#### PATCH /bookings/{booking}/receipt
Re-upload payment receipt.

**Request Body:**
```json
{
  "receipt": "file"
}
```

---

## Payment API

### Payment Endpoints

#### POST /bookings/{booking}/payment/initiate
Initiate payment for a booking.

**Request Body:** None

**Response:**
```json
{
  "success": true,
  "payment_link": "https://cashfree.com/pay/...",
  "payment_session_id": "session_123",
  "cf_order_id": "order_456",
  "payment_transaction_id": 1,
  "message": "Payment initiated. Redirecting to payment gateway."
}
```

#### GET /bookings/{booking}/payment/return
Return from payment gateway.

**Query Parameters:**
- `order_id` - Cashfree order ID
- `payment_id` - Cashfree payment ID

**Response:** Redirect to tracking page

#### POST /payment/webhook
Cashfree webhook endpoint.

**Headers:**
- `x-webhook-signature` - Cashfree webhook signature
- `x-webhook-timestamp` - Webhook timestamp

**Body:** Cashfree webhook payload

**Response:**
```json
{ "status": "success" }
```

---

## Quotation API

### Quotation Endpoints

#### GET /bookings/{booking}/quotation
Get quotation for a booking.

**Response:**
```json
{
  "id": 1,
  "reference_number": "Q-20261214-ABCD12",
  "status": "sent",
  "service_description": "PAN card application assistance",
  "government_fee": 50.00,
  "cafe_service_charge": 100.00,
  "additional_charges": 0.00,
  "tax_amount": 18.00,
  "discount_amount": 0.00,
  "total_payable": 168.00,
  "currency": "INR",
  "valid_until": "2026-12-21",
  "items": [
    {
      "label": "Government fee",
      "type": "govt_fee",
      "amount": 50.00,
      "is_revenue": false
    },
    {
      "label": "Digital Cafe service charge",
      "type": "cafe_charge",
      "amount": 100.00,
      "is_revenue": true
    }
  ],
  "created_at": "2026-12-14T08:00:00Z"
}
```

#### POST /bookings/{booking}/quotation/accept
Accept a quotation.

**Response:**
```json
{
  "success": true,
  "message": "Quotation accepted successfully"
}
```

#### POST /bookings/{booking}/quotation/decline
Decline a quotation.

**Response:**
```json
{
  "success": true,
  "message": "Quotation declined"
}
```

#### POST /bookings/{booking}/quotation/clarify
Request clarification on a quotation.

**Request Body:**
```json
{
  "note": "Clarification question"
}
```

---

## Refund API

### Refund Endpoints

#### POST /bookings/{booking}/refund
Request a refund for a booking.

**Request Body:**
```json
{
  "reason": "customer_request",
  "notes": "Reason for refund request"
}
```

**Valid Reasons:**
- `cancelled_by_customer` - Cancelled by customer before processing
- `operator_unavailable` - No operator available for the service
- `service_unavailable` - Service temporarily unavailable
- `payment_failed` - Payment failed or was declined
- `duplicate_payment` - Duplicate payment detected
- `service_cancelled` - Service cancelled by provider
- `customer_request` - Customer requested refund
- `other` - Other reason

**Response:**
```json
{
  "success": true,
  "message": "Refund request submitted for review",
  "refund": {
    "id": 1,
    "refund_amount": 100.00,
    "status": "requested",
    "reason": "customer_request"
  }
}
```

#### GET /refunds
List customer's refunds.

**Response:**
```json
{
  "refunds": [
    {
      "id": 1,
      "tracking_code": "TDP-XXXX-XXXX",
      "refund_amount": 100.00,
      "reason": "customer_request",
      "status": "requested",
      "requested_at": "2026-12-14T08:00:00Z"
    }
  ]
}
```

#### GET /admin/refunds
List all refunds (admin only).

#### PATCH /admin/refunds/{refund}/approve
Approve a refund (admin only).

**Request Body:**
```json
{
  "notes": "Approval notes"
}
```

#### PATCH /admin/refunds/{refund}/reject
Reject a refund (admin only).

**Request Body:**
```json
{
  "notes": "Rejection reason"
}
```

---

## Settlement API

### Settlement Endpoints

#### GET /admin/settlements
List all settlement batches.

**Response:**
```json
{
  "settlements": [
    {
      "id": 1,
      "reference_number": "SET-20261214-ABCD12",
      "operator_id": 1,
      "status": "pending_review",
      "operator_payable": 80.00,
      "company_share": 20.00,
      "net_collection": 100.00,
      "created_at": "2026-12-14T08:00:00Z"
    }
  ]
}
```

#### POST /admin/settlements/calculate
Calculate settlement batch for an operator.

**Request Body:**
```json
{
  "operator_id": 1,
  "notes": "Optional notes"
}
```

#### PATCH /admin/settlements/{settlement}/approve
Approve settlement batch.

**Request Body:**
```json
{
  "notes": "Approval notes"
}
```

#### PATCH /admin/settlements/{settlement}/process
Mark settlement as processed.

**Request Body:**
```json
{
  "evidence": "Bank transfer reference"
}
```

#### PATCH /admin/settlements/{settlement}/reverse
Reverse settlement.

**Request Body:**
```json
{
  "reversal_reason": "Reason for reversal"
}
```

---

## Operator API

### Operator Endpoints

#### GET /provider/dashboard
Get provider dashboard data.

**Response:**
```json
{
  "bookings": [
    {
      "id": 1,
      "tracking_code": "TDP-XXXX-XXXX",
      "status": "assigned",
      "service": { "name": "PAN Card Service" },
      "user": { "name": "John Doe" }
    }
  ]
}
```

#### PATCH /provider/bookings/{booking}/accept
Accept assigned booking.

#### PATCH /provider/bookings/{booking}/reject
Reject assigned booking.

**Request Body:**
```json
{
  "provider_note": "Reason for rejection"
}
```

#### PATCH /provider/bookings/{booking}/status
Update booking status.

**Request Body:**
```json
{
  "status": "in_progress"
}
```

---

## Admin API

### Admin Endpoints

#### GET /admin/dashboard
Get admin dashboard statistics.

**Response:**
```json
{
  "stats": {
    "bookings_total": 100,
    "active_requests": 25,
    "pending_requests": 10,
    "completed_total": 50,
    "operators_total": 10,
    "operators_active": 5,
    "collected_total": 5000.00,
    "quotations_awaiting_customer": 5,
    "payments_pending": 3
  }
}
```

#### GET /admin/bookings
List all bookings.

#### PATCH /admin/bookings/{booking}/status
Update booking status.

#### PATCH /admin/bookings/{booking}/payment
Review payment.

#### GET /admin/providers
List providers.

#### GET /admin/operators
List operators.

---

## Error Responses

### Error Response Format
```json
{
  "error": "Error message"
}
```

### HTTP Status Codes

| Code | Meaning |
|------|---------|
| 200 | OK |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Not Found |
| 409 | Conflict |
| 422 | Validation Error |
| 429 | Too Many Requests |
| 500 | Internal Server Error |

### Validation Errors

**Response:**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": ["The email field is required."],
    "name": ["The name field is required."]
  }
}
```
