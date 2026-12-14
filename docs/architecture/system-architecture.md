# System Architecture

## Overview

Digital Cafe Online is a Laravel 12-based digital service marketplace platform connecting customers with certified cyber cafe operators for government form filing and digital documentation services.

## High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                    CLIENT LAYER                                 │
│  ┌─────────────┐  ┌──────────────────┐  ┌─────────────────────┐│
│  │   Customer  │  │     Provider     │  │    Admin / Operator   ││
│  │  (Web UI)   │  │   (Provider App) │  │   (Admin Dashboard)   ││
│  └─────────────┘  └──────────────────┘  └─────────────────────┘│
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                      API GATEWAY (Laravel)                      │
│  ┌──────────────┐  ┌──────────────┐  ┌─────────────────────┐  │
│  │   Routes     │  │ Middleware   │  │   Controllers         │  │
│  │   (web.php)  │  │ (Auth, CSRF) │  │   (Payment, Booking)  │  │
│  └──────────────┘  └──────────────┘  └─────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                    BUSINESS LOGIC LAYER                         │
│  ┌──────────────┐  ┌──────────────┐  ┌─────────────────────┐  │
│  │  Services    │  │   Policies   │  │   Observers           │  │
│  │   (Services) │  │   (Policies) │  │   (BookingObserver)   │  │
│  └──────────────┘  └──────────────┘  └─────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                    DATA ACCESS LAYER                            │
│  ┌──────────────┐  ┌──────────────┐  ┌─────────────────────┐  │
│  │   Models     │  │  Migrations  │  │   Seeders             │  │
│  │   (Eloquent) │  │   (SQLite)   │  │   (DatabaseSeeder)    │  │
│  └──────────────┘  └──────────────┘  └─────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

## Core Components

### 1. Booking System
The booking system is the core of the platform, managing the lifecycle of service requests from creation to completion.

**Booking States:**
- `pending` - Initial state after booking creation
- `under_review` - Admin reviewing the booking
- `approved` - Admin approved, awaiting quotation (if manual quote)
- `rejected` - Admin rejected the booking
- `cancelled` - Booking cancelled by customer/admin/system
- `completed` - Work completed and delivered

### 2. Payment System
Handles all payment processing through Cashfree PG SDK.

**Payment Statuses:**
- `not_required` - No payment needed (free service)
- `created` - Payment order created
- `pending` - Payment awaiting customer action
- `processing` - Payment being processed by gateway
- `paid` - Payment confirmed and settled
- `failed` - Payment failed
- `cancelled` - Payment cancelled
- `partially_refunded` - Partial refund issued
- `refunded` - Full refund completed
- `reconciliation_required` - Gateway and internal records disagree

### 3. Quotation System
Handles quotation creation, versioning, and customer approval.

**Quotation Statuses:**
- `not_required` - Fixed-price service, no quotation needed
- `draft` - Admin created draft
- `sent` - Quotation sent to customer
- `accepted` - Customer accepted
- `declined` - Customer declined
- `expired` - Quotation validity expired
- `cancelled` - Admin cancelled

### 4. Operator Management
Handles operator registration, assignment, and work tracking.

**Operator Statuses:**
- `inactive` - Not active
- `active` - Active and available
- `pending` - Pending approval
- `busy` - Currently working on a job

### 5. Settlement System
Handles operator earnings calculation and settlement processing.

**Settlement Statuses:**
- `pending_review` - Awaiting admin approval
- `approved` - Admin approved
- `processing` - Payment being processed
- `paid` - Payment confirmed
- `failed` - Payment failed
- `reversed` - Settlement reversed

### 6. SLA Tracking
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

## Data Flow

### 1. Customer Booking Flow
```
Customer → Booking Creation → Quotation (if manual) → Payment → 
Operator Assignment → Processing → Proof Submission → Admin Review → 
Completion → Delivery
```

### 2. Payment Flow
```
Payment Initiation → Cashfree Order → Payment Gateway → Webhook → 
Payment Verification → Receipt Generation → Booking Status Update
```

### 3. Refund Flow
```
Refund Request → Admin Review → Approval/Rejection → Gateway Refund → 
Ledger Update → Customer Notification
```

## Security Architecture

### Authentication
- Default web guard for customers
- Separate `provider` guard for providers
- `operator` session-based authentication for operators

### Authorization
- Policy-based authorization for all actions
- Role-based access control (Admin, Customer, Provider, Operator)
- Resource-level ownership checks

### Security Measures
- CSRF protection on all forms
- CSRF exemption for webhook endpoints (Cashfree)
- Rate limiting on public endpoints
- Signed URLs for document access
- Encrypted document storage
- Role-based access control

## External Integrations

### Cashfree PG SDK
- Payment processing
- Webhook signature verification
- Refund processing

### Email System
- Configurable SMTP via Mailtrap
- Queue-based email delivery
- Notification templates

### File Storage
- Local filesystem for development
- Configurable cloud storage for production
- Encrypted document storage

## Configuration

Environment variables are configured in `.env`:
- `APP_ENV` - Application environment
- `APP_DEBUG` - Debug mode
- `APP_URL` - Application URL
- `DB_CONNECTION` - Database connection
- `CACHE_STORE` - Cache store
- `SESSION_DRIVER` - Session driver
- `QUEUE_CONNECTION` - Queue connection
- `CASHREE_CLIENT_ID` - Cashfree client ID
- `CASHREE_CLIENT_SECRET` - Cashfree client secret
- `MAIL_MAILER` - Mail driver
- `MAIL_HOST` - Mail host
- `MAIL_PORT` - Mail port
- `MAIL_USERNAME` - Mail username
- `MAIL_PASSWORD` - Mail password
