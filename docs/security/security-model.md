# Security Model

## Overview

Digital Cafe Online implements a comprehensive security model to protect user data, payment information, and system integrity across all layers of the application.

## Authentication System

### Authentication Guards

The application uses Laravel's authentication guard system with three distinct guards:

| Guard | Purpose | Users |
|-------|---------|-------|
| `web` | Customer authentication | Registered customers |
| `provider` | Provider authentication | Service providers |
| `operator` | Operator authentication | Cyber cafe operators |

### Authentication Flow

```
1. User submits credentials
2. Validate credentials against database
3. Create authenticated session
4. Regenerate session ID (prevent session fixation)
5. Set secure session cookies
6. Redirect to appropriate dashboard
```

### Password Security

- Passwords hashed using bcrypt with Laravel's default cost factor
- Password reset via email verification
- Password reset tokens expire after 60 minutes
- Password history not enforced (configurable)

## Authorization System

### Role-Based Access Control (RBAC)

| Role | Permissions |
|------|-------------|
| Customer | View own bookings, create bookings, view own receipts, request refunds |
| Provider | View assigned bookings, accept/reject assignments, update progress |
| Operator | View assigned bookings, accept/reject assignments, update progress, submit proof |
| Admin | Full access to all resources |

### Authorization Checks

All authorization checks are performed server-side:

1. **Route-level middleware**: Route-level access control
2. **Controller-level checks**: Controller method authorization
3. **Resource-level checks**: Resource ownership verification
4. **Action-level checks**: Action-specific authorization

### Authorization Example

```php
// Controller method authorization
public function show(Request $request, Booking $booking): View|RedirectResponse
{
    abort_unless($booking->user_id === $request->user()->id, 403);
    return view('bookings.show', compact('booking'));
}
```

## Data Protection

### Data Encryption

| Data Type | Protection Method |
|-----------|-------------------|
| Passwords | bcrypt hashing |
| Password reset tokens | Secure random tokens |
| Session data | Encrypted session cookies |
| Document files | Encrypted file storage |
| API tokens | Secure random tokens |

### Document Storage

Documents are stored securely:

1. Files stored in encrypted storage (`documents_encrypted` disk)
2. File paths stored in database (not actual file paths)
3. Signed URLs for temporary access
4. Signed URL revocation support
5. Cross-user access prevention

### Signed URL Security

Signed URLs provide temporary access to documents:

1. URL contains signature parameter
2. Signature verified on access
3. URLs can be revoked
4. Revoked URLs return 404
5. Revocation stored in cache with 24h TTL

## Session Security

### Session Configuration

- Session driver: Configurable (database, file, redis)
- Session cookie: HttpOnly, Secure
- Session lifetime: Configurable
- Session regeneration on login
- Session invalidation on logout

### CSRF Protection

- CSRF tokens on all state-changing forms
- CSRF middleware on all POST/PUT/PATCH/DELETE routes
- CSRF exemption for webhook endpoints (Cashfree)
- CSRF token regeneration on login

## Input Validation

### Input Validation Rules

| Field | Validation Rules |
|-------|-----------------|
| name | required, string, max:255 |
| email | required, email, max:255, unique |
| password | required, string, min:8 |
| phone | required, string, max:20 |
| amount | required, numeric, min:0 |
| date | required, date |
| time | required, date_format:H:i |
| file | required, file, max:2048 |

### Input Sanitization

- All user input validated before processing
- File uploads validated by MIME type and size
- SQL injection prevented via parameterized queries (Eloquent)
- XSS prevention via Blade escaping
- CSRF protection on all forms

## Error Handling

### Error Response Format

```json
{
  "error": "Error message"
}
```

### Error Logging

- All errors logged with context
- Security-relevant errors logged separately
- Stack traces logged in development only
- User-facing error messages sanitized

### Error Handling by Type

| Error Type | HTTP Status | User Message |
|------------|-------------|--------------|
| Validation error | 422 | Field-specific error messages |
| Authentication error | 401 | Unauthorized |
| Authorization error | 403 | Forbidden |
| Not found | 404 | Not Found |
| Conflict | 409 | Conflict |
| Too many requests | 429 | Too Many Requests |
| Server error | 500 | Internal Server Error |

## Rate Limiting

### Rate Limit Configuration

| Endpoint | Limit | Window |
|----------|-------|--------|
| Login | 5 attempts | 15 minutes |
| Registration | 3 attempts | 15 minutes |
| Verification resend | 3 attempts | 15 minutes |
| Service application | 5 attempts | 1 hour |
| Contact form | 3 requests | 1 hour |
| General API | 30 requests | 1 hour |

### Rate Limit Response

```json
{
  "error": "Too many requests. Please try again later."
}
```

## Security Headers

### Security Headers Implemented

| Header | Value | Purpose |
|--------|-------|---------|
| Content-Security-Policy | dynamic | Prevent XSS |
| Strict-Transport-Security | max-age=31536000 | Enforce HTTPS |
| X-Frame-Options | DENY | Prevent clickjacking |
| X-Content-Type-Options | nosniff | Prevent MIME sniffing |
| Referrer-Policy | strict-origin-when-cross-origin | Control referrer info |
| Permissions-Policy | camera=(), microphone=(), geolocation=(), payment=() | Restrict API access |

### Content Security Policy

Dynamic CSP based on environment:
- Local development: Allows Vite HMR
- Production: Strict policy
- All sources explicitly defined

## File Upload Security

### File Upload Validation

- File type validation by MIME type
- File size validation (max 2MB for documents)
- File extension validation
- File content validation (not just extension)

### File Storage

- Files stored outside web root
- Files served via signed URLs
- File access logged
- Cross-user access prevented

## Audit Logging

### Audit Log Events

| Event | Description |
|-------|-------------|
| booking.created | Booking created |
| booking.status_changed | Booking status changed |
| booking.completed | Booking completed |
| payment.transitioned | Payment status changed |
| webhook.transitioned | Payment webhook processed |
| quotation.transitioned | Quotation status changed |
| work.transitioned | Work status changed |
| refund.transitioned | Refund status changed |
| settlement.transitioned | Settlement status changed |

### Audit Log Fields

| Field | Description |
|-------|-------------|
| subject_type | Model class name |
| subject_id | Model ID |
| action | Action performed |
| description | Human-readable description |
| properties | Additional context data |
| created_at | Timestamp |

## Security Best Practices

### Input Validation

- All user input validated before processing
- File uploads validated by MIME type and size
- SQL injection prevented via parameterized queries
- XSS prevention via Blade escaping
- CSRF protection on all forms

### Error Handling

- Errors logged with context
- User-facing error messages sanitized
- Stack traces not exposed to users
- Security-relevant errors logged separately

### Session Security

- Session cookies marked HttpOnly and Secure
- Session ID regenerated on login
- Session invalidated on logout
- Session lifetime configurable

### API Security

- All API endpoints authenticated
- Rate limiting on all endpoints
- Input validation on all endpoints
- Error messages sanitized

## Security Checklist

- [ ] All forms have CSRF tokens
- [ ] All API endpoints authenticated
- [ ] All user input validated
- [ ] File uploads validated by MIME type
- [ ] File uploads validated by size
- [ ] Passwords hashed with bcrypt
- [ ] Session cookies marked HttpOnly and Secure
- [ ] Session ID regenerated on login
- [ ] Security headers configured
- [ ] Error messages sanitized
- [ ] Security-relevant events logged
- [ ] Audit trail maintained
- [ ] Access control enforced server-side
- [ ] Cross-user access prevented
- [ ] Signed URLs used for file access
- [ ] Signed URL revocation enforced
