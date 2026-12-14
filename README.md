# Shipment Management System - Laravel 12

A production-oriented Laravel web application based on the supplied **2026 Incoming Shipments** and **Releasing Budget & Monitoring** Excel workflows.

## What is implemented

- Public Jaziah Customs Brokerage website with Home, About Us, Services, Contact and Login navigation
- Responsive brand-aligned public pages with an original port hero image
- Validated and throttled website inquiry form with a persistent admin inbox and optional email delivery
- Authentication with active/inactive users
- Role-based permissions: Admin, Operations, Customs/Releasing, Finance/Billing, Viewer
- Executive dashboard with shipment, customs, deadline, billing, budget and deposit KPIs
- Shipment / B-L registry
- Customs entry management and stage workflow
- IAS, PDEA, and other customs requirement checklists with owners, deadlines, evidence, audit history, and payment-stage completion gates
- HR employee profiles, facial/geofenced attendance, deductions, payroll processing, and printable payslips
- Split-entry support using a many-to-many Customs Entry ↔ Container relationship
- Physical container registry and duplicate prevention
- Storage, Delivery Order and detention deadlines
- Scheduled deadline alert scanner
- Examiner / appraiser assignments
- E-Trade / portal milestones and status fields
- Releasing batches (weekly periods instead of separate weekly workbooks)
- Effective-dated rate master
- Automatic releasing-budget generation from rates
- Historical rate snapshots on every generated budget line
- Fund disbursements
- Actual expenses
- Budget-vs-actual liquidation, variance, additional releasing, reimbursement and cash return
- Container deposit workflow and refund tracking
- Client billing, billing lines and payments
- Private CI / Packing List / shipment-document upload and download
- Reports with CSV and XLSX export
- Legacy Excel workbook analyzer/importer with normalization and row-level errors
- Master data for consignees, shippers, shipping lines, ports, trucking providers, banks, payment methods, charge types and customs personnel
- Audit trail with old/new values, user, timestamp, IP address and user agent
- Feature/unit tests for split entries, rate snapshots, date validation and viewer authorization

## Technical baseline

- PHP 8.2+
- Laravel 12.x
- MySQL / MariaDB for production and deployment verification
- SQLite in-memory for fast automated test runs
- PhpSpreadsheet 5.x for `.xlsx` import/export
- No Node/Vite build is required for the current UI. CSS and JavaScript are served directly from `public/`.

## Fast setup on Laragon (Windows)

1. Install/enable a **PHP 8.2 or newer** version in Laragon.
2. Put this project in your Laragon `www` directory, for example:
   `C:\laragon\www\shipment-management-system`
3. Open Laragon Terminal in the project directory.
4. Run `composer install` using the committed lock file.
5. Copy `.env.example` to `.env`.
6. Create a MySQL database named `shipment_management` (or choose another name).
7. Set the `DB_*` values in `.env`.
8. Run `php artisan key:generate`.
9. Run `php artisan migrate --seed`.
10. Run `php artisan storage:link` if you later enable public files. Current shipment documents remain private and do not need this symlink.
11. Open the Laragon site URL, typically `http://shipment-management-system.test`.

The public website is served at `/`. Authenticated staff use `/login`, then enter the operations system at `/dashboard`.

## Facial attendance kiosk

The public, no-login attendance page is available at `/attendance-kiosk`. HR staff must first open an employee profile, choose **Enroll Face**, capture three face samples, and assign the employee's work-site coordinates, permitted radius, and shift. Employees do not enter an ID at the kiosk; the server identifies the uniquely closest active enrollment and rejects ambiguous matches.

Clock-in and clock-out use the application server's date and time. The kiosk accepts either a live blink or an intentional left-and-right head turn, requires one detected face, and verifies a GPS reading within the assigned radius. GPS accuracy, calculated site distance, face-match distance, IP address, and the accepted/rejected result are retained in the attendance audit; photographs and live camera frames are not stored. Face descriptors are encrypted in the database and are never sent back to the public kiosk.

Camera and geolocation work on `localhost` during development. A deployed kiosk must use HTTPS and the browser must be allowed to access its camera and location. Set `HR_FACE_MATCH_THRESHOLD`, `HR_FACE_IDENTITY_MARGIN`, `HR_MAX_LOCATION_ACCURACY_METERS`, and `HR_MIN_CLOCK_OUT_SECONDS` only after controlled testing with the actual kiosk devices.

### Initial administrator

Set `INITIAL_ADMIN_EMAIL` and a unique `INITIAL_ADMIN_PASSWORD` before the first `php artisan migrate --seed`. The seeder never restores a default password and never overwrites an existing administrator password.

## Scheduler / deadline alerts

The command `shipments:scan-deadlines` generates Storage, DO and Detention alerts for open entries and resolves alerts after pull-out.

For local development, run Laravel's scheduler worker. For a server deployment, configure the normal Laravel scheduler cron entry.

## Legacy workbook import

Go to **Legacy Excel Import** and choose one of these profiles:

- Incoming Shipments Data
- 2026 MNL Shipments
- Container Deposit Status
- Davao Storage & Detention
- Releasing Budget & Monitoring

The importer analyzes before committing. It normalizes shipping-line aliases, preserves B/L values as text, parses numbered container lists, reuses existing containers, supports shared containers across split entries, flags suspicious dates, and updates an existing entry instead of creating a duplicate entry number.

See `docs/IMPORT_MAPPING.md` for the workbook-to-database field mapping.

## Rate master

Rates are effective-dated. A budget line stores `rate_id`, `unit_rate`, quantity, VAT metadata and calculated amount. If the Rate Master changes later, an old budget keeps the historical `unit_rate` snapshot used when it was generated.

The seeder contains several **initial sample/migrated rates** from the supplied workbook patterns. Verify every tariff before production use.

## Roles

### Admin
Full system access.

### Operations
Shipment, customs, containers, movement/deadline tracking, documents, reports and legacy import.

### Customs / Releasing
Customs workflow, releasing budgets, batches, documents, reports and import. Rate editing is intentionally left to Admin by default.

### Finance / Billing
Budgets, expenses, liquidations, container deposits, billing/payments and reports.

### Viewer
Read-only dashboard, shipment, customs, container, budget, deposit, billing and report screens.

### IT
Dashboard and Human Resources access. Only users assigned the IT role see the Human Resources navigation menu, including Employees, Attendance, Deductions and Payroll & Payslips. Assign this role through Administration > Users & Roles.

Edit `config/permissions.php` if your company needs a different access matrix.

## Important production hardening

Before production:

1. Change the seeded admin password.
2. Set `APP_ENV=production` and `APP_DEBUG=false`.
3. Use HTTPS.
4. Back up MySQL automatically.
5. Configure a real mail transport if alerts should be emailed.
6. Add company-specific backup/retention rules for uploaded CI/PL/receipts.
7. Review imported records before relying on financial totals.
8. Verify approved rates/tariffs in Rate Master.
9. Configure the Laravel scheduler.
10. Run `php artisan test` after Composer dependencies are installed.
11. Enable PHP GD and set upload/post limits to at least 32 MB with a 512 MB memory limit for workbook imports.
12. Set `INITIAL_ADMIN_PASSWORD` before production seeding and `SESSION_SECURE_COOKIE=true` behind HTTPS.
13. Start from `.env.production.example`; use a dedicated MySQL account instead of `root`.
14. Run `composer check-platform-reqs`, `php artisan migrate --force`, and `php artisan optimize` during deployment.
15. Confirm `php artisan route:list --path=storage` returns no generic private-file route.
16. On Windows/Laragon, register `php artisan schedule:run` as a once-per-minute Scheduled Task and confirm `app:deployment-check` reports a recent scheduler heartbeat.

Run `php artisan app:deployment-check` after configuring the production `.env`. Deployment should remain blocked until every check reports `PASS`.

## Project documentation

- `docs/ARCHITECTURE.md` — normalized data model and workflows
- `docs/IMPORT_MAPPING.md` — mappings from both supplied Excel workbooks
- `docs/INSTALL_LARAGON.md` — detailed Windows/Laragon setup

## Variable budget lines and LCL / C29-style quantities

The costing engine supports fixed charges, per-container charges, per-day storage, and quantity-based LCL units (`PER CBM`, `PER RT`, and `PER PACKAGE`). Customs entries therefore store both physical container links and an optional cargo quantity/unit for LCL or loose cargo.

Automatic budget generation is strict: if a selected charge has no applicable effective rate, the system stops and tells the user to maintain Rate Master rather than silently producing an incomplete budget. Draft budgets also support controlled manual/variable lines for one-off O/E or shipment-specific charges; those lines are locked after approval.

## Report types

The Reports module provides filtered on-screen reports and CSV/XLSX export for:

- Shipment / Customs
- Releasing Budgets
- Actual Expenses
- Container Deposits
- Billing / Payments

Common filters include date range, consignee, shipping line, port, selectivity and status, with Releasing Batch filtering for finance/releasing reports where applicable.
