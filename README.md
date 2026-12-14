# Jaziah_customs_brokerage — Laravel starter project

Starter application for a Philippine small business covering employee records, attendance, late/undertime/absence tracking, sales, void logging, petty-cash vouchers, beginning balance, deposits, and payroll drafts.

## Requirements
- PHP 8.2+ and Composer
- MySQL 8+ (or SQLite for local testing)
- PHP extensions required by Laravel 12 (`pdo`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `bcmath`)

## Install
1. Extract the project and enter its folder.
2. Run `composer install`.
3. Copy `.env.example` to `.env` and configure database credentials.
4. Run `php artisan key:generate`.
5. Create the database named in `.env` (default `shiftledger`).
6. Run `php artisan migrate`.
7. Run `php artisan serve` and open `http://127.0.0.1:8000`.

For Apache hosting, point the domain or subdomain document root to the project's `public` directory (not the repository root). The included `public/.htaccess` forwards routes such as `/login` to Laravel's front controller. Enable `mod_rewrite` and allow `.htaccess` overrides for the directory.

For SQLite, set `DB_CONNECTION=sqlite`, set `DB_DATABASE` to the absolute path of `database/database.sqlite`, and create that empty file before migrating.

## Modules included
- Dashboard with today's sales, approved expenses, attendance count and an estimated cash position.
- Employee list/create with daily/hourly rate and weekly rest day.
- Attendance entry with present/absent/rest day/leave, time in/out, late minutes and undertime minutes. It warns when at least three absence records are entered in the current week.
- Sales ledger and void action. Voids require a reason and write an audit log; the original sale is retained with status `void`.
- Petty cash voucher entry and approval.
- Cash entries for beginning balance, bank deposits, cash in and cash out.
- Payroll draft calculation and a payroll history table including SSS, PhilHealth and Pag-IBIG deduction fields.

## Important production-readiness notes
This is an **installable starter**, not yet a fully secured production payroll/POS system. Before live use:
- Add login, role-based authorization, CSRF-tested workflows, and restrict void/expense approval/payroll approval to designated roles. The current void form records a reason and audit log but does not yet enforce role permissions.
- Add edit/correction workflows with audit history, closing-shift reconciliation, receipt uploads, inventory, export/printable payslips, and backup/restore procedures.
- Verify Philippine labor rules, wage orders, overtime, night-shift differential (the 3 PM–11 PM shift includes night work), holidays, rest-day premiums, 13th-month pay, statutory contribution tables, tax withholding and deduction limits with a qualified payroll professional. Do not treat the manually entered SSS/PhilHealth/Pag-IBIG values as an official calculation.
- Confirm what “3 consecutive in a week” means. The current implementation flags **three or more absent attendance records within the current Monday–Sunday week**, not necessarily three consecutive calendar/work days. It does not automatically terminate or penalize an employee.
- Confirm whether the shift crosses midnight or includes an unpaid meal break, and define official opening/closing checklists. The shift is currently displayed as 3:00 PM–11:00 PM; scheduled shift enforcement is not automatic.
- Confirm whether a deposit reduces physical cash on hand and should be treated separately in bank balance reports. The dashboard cash figure is only an estimate and needs formal reconciliation logic before accounting use.

## Acceptance / function checklist
Run these manually after installation:
- [ ] Dashboard loads with zero-data state and after adding records.
- [ ] Employee can be created; duplicate employee number is rejected.
- [ ] Attendance can be recorded once per employee/date; duplicate day updates the existing row.
- [ ] Late and undertime minutes save and appear in the attendance table.
- [ ] Three absence records during the current week show a warning.
- [ ] Sale can be posted; duplicate reference is rejected.
- [ ] Void requires a reason, changes status to `void`, retains the sale, and creates an audit log row.
- [ ] Petty cash voucher saves as pending; approval changes it to approved.
- [ ] Beginning balance, deposit, cash-in and cash-out entries save and appear in the ledger.
- [ ] Payroll draft calculates gross pay, attendance deductions, statutory deduction fields and net pay.
- [ ] Payroll period validation rejects an end date earlier than start date.
- [ ] Validate calculation against a manually prepared sample payroll before using real employee data.
- [ ] Verify permissions, backups, HTTPS, error logging, and access to personal payroll information before production launch.

## Current calculation assumptions
- Daily pay = number of attendance rows marked `present` × employee daily rate.
- Late and undertime deductions = recorded minutes converted to hours × hourly rate (hourly rate falls back to daily rate ÷ 8).
- Absence deduction = attendance rows marked `absent` × daily rate.
- SSS, PhilHealth, Pag-IBIG and other deductions are manually supplied when creating each draft.
- This simple starter does not yet calculate overtime, night differential, holidays, rest-day premiums, tax, 13th-month pay, statutory employer shares, or payroll cut-off proration.
