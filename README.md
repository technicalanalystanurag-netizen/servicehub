# ServiceHub

ServiceHub is a Laravel-based three-sided service marketplace that connects customers, admins, and service providers in one workflow.

The system allows customers to browse services and submit bookings with payment receipts, admins to verify payments and manage platform data, and providers to manage assigned jobs, submit proof of work, and track completed work.

## Project Overview

ServiceHub was built as a full service marketplace web application suitable for an FYP demonstration or portfolio showcase.

Core idea:

```text
Customer books service -> Admin verifies payment -> Provider completes job -> Admin verifies proof
```

This creates a realistic marketplace flow with role-based access control, service assignment, payment review, provider job management, and completion quality control.

## Key Features

- Customer registration and login
- Admin authentication and role-based access
- Provider portal with separate provider login
- Service management with images
- Category/service browsing
- Customer booking with payment receipt upload
- Admin payment verification
- Provider job acceptance and progress updates
- Proof-of-work image submission
- Admin proof review and completion approval
- User management
- Provider management
- Booking management
- Provider availability management
- Responsive dashboards and modern UI

## User Roles

### Customer

Customers can:

- Register and log in
- Browse available services
- View service provider details
- Create bookings
- Upload payment receipts
- Track booking status
- Re-upload payment receipts if payment is rejected
- View provider proof-of-work updates

### Admin

Admins can:

- Manage services
- Manage users
- Manage providers
- Review payment receipts
- Approve or reject payments
- View all bookings
- Review provider proof-of-work submissions
- Approve completion or send proof back to provider
- View dashboard statistics

### Provider

Providers can:

- Log in through the provider portal
- View assigned bookings
- Accept or reject approved jobs
- Update job status
- Mark work ready for completion review
- Upload proof-of-work images
- Resubmit proof if admin sends it back
- Manage availability: available, busy, inactive
- View completed jobs and earnings summary

## Main Workflow

1. Customer books a service and uploads payment receipt.
2. Booking starts as `pending`.
3. Payment starts as `pending_review`.
4. Admin reviews the receipt.
5. If payment is approved, booking becomes `approved`.
6. Provider can accept or reject the approved job.
7. Provider starts work and updates status to `in_progress`.
8. Provider uploads proof and submits completion.
9. Booking becomes `completion_review`.
10. Admin reviews the proof.
11. If proof is approved, booking becomes `completed`.
12. If proof is rejected, booking returns to `in_progress` and provider resubmits proof.

## Booking Statuses

```text
pending
approved
in_progress
completion_review
completed
rejected
cancelled
```

## Payment Statuses

```text
pending_review
approved
rejected
```

## Proof Statuses

```text
pending
approved
rejected
```

## Demo Accounts

After seeding the database, use these demo accounts:

```text
Admin
Email: admin@example.com
Password: password

Customer
Email: customer@example.com
Password: password
```

Provider demo accounts use:

```text
Password: password
```

Example provider emails:

```text
plumbing@servicehub.test
electrical@servicehub.test
aircon@servicehub.test
cleaning@servicehub.test
appliance@servicehub.test
assembly@servicehub.test
general@servicehub.test
```

Provider portal:

```text
/provider/login
```

## Tech Stack

- Laravel 12
- PHP 8.2+
- Blade
- Tailwind CSS
- Vite
- MySQL or SQLite
- Laravel Storage
- PHPUnit

## Local Setup

Install dependencies:

```bash
composer install
npm install
```

Create environment file:

```bash
cp .env.example .env
php artisan key:generate
```

Configure your database in `.env`.

For SQLite on Windows:

```bash
type nul > database\database.sqlite
```

Run migrations and seeders:

```bash
php artisan migrate:fresh --seed
```

Create the public storage link:

```bash
php artisan storage:link
```

Build frontend assets:

```bash
npm run build
```

Start the application:

```bash
php artisan serve
```

Visit:

```text
http://127.0.0.1:8000
```

## Development Commands

Run Vite during development:

```bash
npm run dev
```

Run tests:

```bash
php artisan test
```

Clear caches:

```bash
php artisan optimize:clear
```

## Main Routes

```text
/login
/register
/dashboard
/services
/bookings
/admin/services
/admin/bookings
/admin/users
/admin/providers
/provider/login
/provider/dashboard
/provider/bookings
```

## Storage

Uploaded files are stored through Laravel's public storage disk.

Common upload directories:

```text
storage/app/public/receipts
storage/app/public/services
storage/app/public/providers
storage/app/public/proof-of-work
```

Make sure this command has been run:

```bash
php artisan storage:link
```

## Testing Checklist

Before demo or presentation:

- Customer can create a booking with receipt.
- Admin can approve payment.
- Provider can see assigned approved booking.
- Provider can accept job.
- Provider can mark job in progress.
- Provider can upload proof-of-work.
- Admin can approve proof and complete booking.
- Admin can reject proof with a note.
- Provider can resubmit proof.
- Delete operations work without 405 errors.
- Admin-only pages are protected from regular users.
- Provider portal is protected from inactive providers.

## Portfolio Summary

Built ServiceHub, a Laravel-based three-sided service marketplace connecting customers, admins, and service providers.

Key features:

- Customer booking and payment receipt upload
- Admin payment verification
- Provider job management
- Proof-of-work submission
- Admin completion approval
- Role-based access control
- Service, user, provider, and booking management

## Project Purpose

This project demonstrates a real-world service marketplace workflow with multiple user roles, database relationships, file uploads, status management, access control, and a polished responsive interface.
