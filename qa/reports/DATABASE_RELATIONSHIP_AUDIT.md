# Database Relationship Audit — ServiceHub

**Date:** 2026-12-11  
**Database:** SQLite (database/database.sqlite)  
**Total Migrations:** 22

## Tables

### 1. users
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| name | string | NO | — | User full name |
| email | string | NO | unique | User email |
| email_verified_at | timestamp | YES | NULL | Email verification timestamp |
| password | string | NO | — | Hashed password |
| remember_token | string | YES | NULL | Remember me token |
| role | string | NO | — | User role (admin, user, etc.) |
| profile_photo_path | string | YES | NULL | Profile photo path |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Has many: bookings (via user_id)

### 2. service_categories
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| name | string | NO | — | Category name |
| hindi_name | string | YES | NULL | Hindi name |
| slug | string | YES | unique | URL slug |
| emoji | string | NO | '📄' | Category emoji |
| description | text | YES | NULL | Category description |
| is_active | boolean | NO | true | Active status |
| sort_order | integer | NO | 0 | Sort order |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Has many: services (via category_id)

### 3. services
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| name | string | NO | — | Service name |
| hindi_name | string | YES | NULL | Hindi name |
| slug | string | YES | unique | URL slug |
| category_id | bigInteger | YES | nullable, FK → service_categories.id | Category |
| provider_id | bigInteger | YES | nullable, FK → providers.id | Provider |
| description | text | NO | — | Service description |
| document_checklist | text | YES | NULL | Required documents |
| price | decimal(8,2) | NO | — | Service price |
| is_featured | boolean | NO | false | Featured flag |
| is_active | boolean | NO | true | Active flag |
| duration | integer | NO | — | Service duration (minutes) |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Belongs to: service_categories (category_id)
- Belongs to: providers (provider_id)
- Has many: bookings (via service_id)
- Has many: service_images (via service_id)

### 4. service_images
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| service_id | bigInteger | NO | FK → services.id | Service |
| image_path | string | NO | — | Image file path |
| sort_order | integer | NO | — | Display order |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Belongs to: services (service_id)

### 5. providers
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| name | string | NO | — | Provider name |
| email | string | NO | unique | Provider email |
| password | string | NO | — | Hashed password |
| ... | various | YES | NULL | Various provider fields |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Has many: services (via provider_id)
- Has many: bookings (via provider_id)

### 6. bookings
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| user_id | bigInteger | YES | nullable, FK → users.id | Customer |
| customer_name | string | NO | — | Customer name |
| whatsapp_number | string | NO | — | WhatsApp number |
| service_id | bigInteger | NO | FK → services.id | Service |
| provider_id | bigInteger | YES | nullable, FK → providers.id | Assigned provider |
| tracking_code | string | YES | unique | Tracking code |
| receipt_number | string | YES | unique | Receipt number |
| total_amount | decimal(8,2) | YES | NULL | Service amount |
| payment_method | string | YES | NULL | Payment method |
| booking_date | date | NO | — | Booking date |
| booking_time | time | YES | NULL | Booking time |
| notes | text | YES | NULL | General notes |
| customer_notes | text | YES | NULL | Customer notes |
| operator_notes | text | YES | NULL | Operator notes |
| admin_notes | text | YES | NULL | Admin notes |
| status | string | NO | — | Booking status |
| receipt_path | string | YES | NULL | Receipt file path |
| payment_status | string | NO | — | Payment status |
| payment_reviewed_at | datetime | YES | NULL | Payment review timestamp |
| payment_review_note | text | YES | NULL | Payment review note |
| provider_note | text | YES | NULL | Provider note |
| proof_image | string | YES | NULL | Proof image path |
| proof_status | string | YES | NULL | Proof status |
| proof_review_note | text | YES | NULL | Proof review note |
| proof_submitted_at | datetime | YES | NULL | Proof submission timestamp |
| proof_reviewed_at | datetime | YES | NULL | Proof review timestamp |
| provider_responded_at | datetime | YES | NULL | Provider response timestamp |
| completed_at | datetime | YES | NULL | Completion timestamp |
| whatsapp_notified | boolean | NO | false | WhatsApp notification sent |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Belongs to: users (user_id)
- Belongs to: services (service_id)
- Belongs to: providers (provider_id)
- Has many: booking_documents (via booking_id)
- Has many: operator_bookings (via booking_id)

### 7. booking_documents
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| booking_id | bigInteger | NO | FK → bookings.id | Booking |
| document_type | string | NO | — | Document type |
| document_label | string | NO | — | Document label |
| file_path | string | NO | — | File path |
| original_name | string | NO | — | Original file name |
| mime_type | string | NO | — | MIME type |
| file_size | integer | YES | NULL | File size in bytes |
| is_verified | boolean | NO | false | Verification status |
| verification_note | text | YES | NULL | Verification note |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Belongs to: bookings (booking_id)

### 8. operators
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| name | string | NO | — | Operator name |
| email | string | NO | unique | Operator email |
| phone | string | YES | NULL | Phone number |
| whatsapp_number | string | YES | NULL | WhatsApp number |
| specialization | string | YES | NULL | Specialization area |
| password | string | NO | — | Hashed password |
| avatar | string | YES | NULL | Avatar path |
| is_approved | boolean | NO | false | Approval status |
| is_active | boolean | NO | true | Active status |
| approved_at | timestamp | YES | NULL | Approval timestamp |
| approved_by | bigInteger | YES | nullable, FK → users.id | Approved by admin |
| approval_notes | text | YES | NULL | Approval notes |
| remember_token | string | YES | NULL | Remember me token |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Belongs to: users (approved_by)
- Has many: operator_bookings (via operator_id)

### 9. operator_bookings
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| booking_id | bigInteger | NO | FK → bookings.id | Booking |
| operator_id | bigInteger | NO | FK → operators.id | Operator |
| status | string | NO | — | Assignment status |
| operator_remarks | text | YES | NULL | Operator remarks |
| accepted_at | datetime | YES | NULL | Acceptance timestamp |
| completed_at | datetime | YES | NULL | Completion timestamp |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:**
- Belongs to: bookings (booking_id)
- Belongs to: operators (operator_id)

### 10. cache
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| key | string | NO | — | Cache key |
| value | mediumtext | NO | — | Cache value |
| expiration | integer | NO | — | Expiration timestamp |

**Relationships:** None

### 11. jobs
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| queue | string | NO | — | Queue name |
| payload | longtext | NO | — | Job payload |
| attempts | smallInteger | NO | 0 | Attempt count |
| reserved_at | integer | YES | NULL | Reservation timestamp |
| available_at | integer | NO | — | Available timestamp |
| created_at | integer | NO | — | Creation timestamp |

**Relationships:** None

### 12. failed_jobs
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| uuid | string | NO | unique | Job UUID |
| connection | text | NO | — | Connection name |
| queue | text | NO | — | Queue name |
| payload | longtext | NO | — | Job payload |
| exception | longtext | NO | — | Exception details |
| failed_at | timestamp | NO | — | Failure timestamp |

**Relationships:** None

### 13. personal_access_tokens
| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| id | bigInteger | NO | auto-increment | Primary key |
| tokenable_type | string | NO | — | Tokenable model type |
| tokenable_id | bigInteger | NO | — | Tokenable model ID |
| name | string | NO | — | Token name |
| token | string | NO | unique | Token value |
| abilities | text | YES | NULL | Token abilities |
| last_used_at | timestamp | YES | NULL | Last used timestamp |
| expires_at | timestamp | YES | NULL | Expiration timestamp |
| created_at | timestamp | YES | NULL | Creation timestamp |
| updated_at | timestamp | YES | NULL | Update timestamp |

**Relationships:** None

## Schema Gaps & Issues

| Issue | Location | Severity | Description |
|-------|----------|----------|-------------|
| Missing indexes | bookings.user_id, bookings.service_id, bookings.provider_id | Medium | Foreign keys not indexed — slow queries on large datasets |
| Missing indexes | booking_documents.booking_id | Medium | Foreign key not indexed |
| Missing indexes | operator_bookings.booking_id, operator_bookings.operator_id | Medium | Foreign keys not indexed |
| No composite index | bookings.status + bookings.payment_status | Low | Common filter combination not indexed |
| No soft deletes | All tables | Low | No soft delete support — deleted records are permanently lost |
| booking_date nullable | bookings.booking_date | Low | Column is nullable but required by business logic |
| payment_method nullable | bookings.payment_method | Low | Column is nullable but should be required for paid bookings |
| provider_id nullable | bookings.provider_id | YES (correct) | Can be null until assigned — correct |
| category_id nullable | services.category_id | YES (correct) | Can be null — services without category |
| provider_id nullable | services.provider_id | YES (correct) | Can be null — services without provider |

## Data Integrity Issues

| Issue | Location | Severity | Description |
|-------|----------|----------|-------------|
| No foreign key constraints | All tables | High | SQLite does not enforce foreign key constraints by default — need `PRAGMA foreign_keys = ON` |
| No unique constraint | bookings.tracking_code | Medium | Column is unique in model but not enforced at DB level |
| No unique constraint | bookings.receipt_number | Medium | Column is unique in model but not enforced at DB level |
| No check constraint | bookings.status | Low | No constraint on valid status values |
| No check constraint | bookings.payment_status | Low | No constraint on valid payment status values |

## Recommended Fixes

1. Add `PRAGMA foreign_keys = ON` to database connection
2. Add unique constraints on tracking_code and receipt_number
3. Add check constraints on status and payment_status
4. Add indexes on foreign keys
5. Add soft deletes to bookings and service_images tables
6. Make booking_date NOT NULL with default current date
7. Add unique index on operators.email (already unique in model but not DB)

## Next Steps
1. Create test cases in qa/test-cases/
2. Run backend tests
3. Run Playwright E2E tests
4. Run security and performance tests
5. Produce final QA report
