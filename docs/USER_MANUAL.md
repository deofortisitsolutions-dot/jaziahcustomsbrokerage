# Jaziah Customs Brokerage User Manual

Version: 1.0  
Audience: Public website visitors, staff users, department users, finance users, HR users, and system administrators

## 1. Introduction

The Jaziah Customs Brokerage system is a web-based platform for managing customs brokerage operations from public inquiry to internal processing, finance monitoring, documentation, reporting, HR attendance, and payroll.

The system has two main areas:

- Public Website - Pages visible to visitors and clients, including Home, About Us, Services, Contact, Login, and the Attendance Kiosk.
- Admin Operations System - Secure internal modules for shipments, customs entries, containers, releasing budgets, expenses, liquidations, deposits, billing, documents, reports, HR, users, master data, inquiries, and audit logs.

The admin system uses role-based access. This means each user only sees the sidebar modules and buttons that match their assigned role and permissions.

## 2. Public Website Manual

### 2.1 Home Page

Purpose: Introduces Jaziah Customs Brokerage and gives visitors a quick view of the company's services.

Users can:

- Read the company introduction.
- Navigate to About Us, Services, Contact, Login, or Dashboard.
- Use the public menu on desktop or the menu button on mobile.

### 2.2 About Us Page

Purpose: Explains the company's background, values, and brokerage focus.

Users can:

- Learn about the company.
- Continue to the Services page.
- Contact the company if they need assistance.

### 2.3 Services Page

Purpose: Lists the customs brokerage and logistics services offered by the company.

Users can:

- Review available services.
- Use service links or page sections for customs clearance, cargo releasing, and shipment monitoring.
- Proceed to the Contact page for inquiries.

### 2.4 Contact Page

Purpose: Allows visitors and clients to send inquiries to the company.

To submit an inquiry:

1. Open the Contact page.
2. Enter the required name, email, subject, and message.
3. Optionally enter a phone number.
4. Submit the form.
5. Wait for the success message confirming the inquiry was received.

What happens after submission:

- The inquiry is saved in the admin system.
- If email delivery is configured, the company email receives a copy.
- Admin users can review the inquiry under Website Inquiries.

Notes:

- The contact form has rate limiting to reduce spam.
- The hidden website field is used as spam protection and should remain empty.

### 2.5 Login Link

Purpose: Allows authorized staff to enter the internal system.

To log in:

1. Click Login from the public website navigation.
2. Enter your registered email address and password.
3. Click the login button.
4. After successful login, the system opens the internal dashboard.

If you are already logged in, the public website shows a Dashboard link instead of Login.

### 2.6 Attendance Kiosk

Purpose: Allows employees to record attendance using face verification and location rules.

The Attendance Kiosk is public in the sense that it does not require a staff account login, but it is intended only for employees whose face profile and work location were enrolled by HR.

Employee use:

1. Open the Attendance Kiosk page.
2. Allow camera access when the browser asks.
3. Allow location access when the browser asks.
4. Follow the on-screen face verification prompt.
5. Wait for the system to confirm the attendance result.

Important requirements:

- The employee must already have an active employee profile.
- HR must have completed face enrollment.
- The employee must be within the allowed work location radius.
- Browser location accuracy must be within the accepted limit.
- Clock-out may be blocked if attempted too soon after clock-in.

Common kiosk issues:

- Camera permission denied - Allow camera access in the browser.
- Location permission denied - Allow location access in the browser or device settings.
- Poor location accuracy - Move near a window or open area and try again.
- Face not recognized - Contact HR to review face enrollment.

## 3. Logging In and Navigation

### 3.1 Login

Only active users can log in. Inactive users should contact an administrator.

Steps:

1. Go to `/login`.
2. Enter email and password.
3. Submit the form.
4. Review any validation message if login fails.

### 3.2 Logout

To end a session:

1. Click Logout in the top bar.
2. The system ends the authenticated session.

Always log out when using a shared device.

### 3.3 Dashboard

The dashboard is the first screen after login. It shows management and operations summaries such as:

- Shipment count
- Customs entry count
- Container count
- Open workload
- Released entries
- Deadline alerts
- Financial exposure, if your role can view finance modules
- Shipment volume trends
- Operational mix by status or selectivity
- Port workload
- Work queues for alerts, recent entries, and budgets

Dashboard numbers and links depend on the user's permissions.

### 3.4 Sidebar Menu

The sidebar is the main navigation menu in the admin system. It is grouped into:

- Overview
- Operations
- Finance and Releasing
- Human Resources
- Documents and Reporting
- Administration

If a menu item is missing, the usual reason is that your user role does not have permission for that module.

### 3.5 Admin Module Navigation Screenshots

The screenshots below show the actual admin screens with the sidebar visible. The available items may change depending on the user's role. HR modules are not included in these navigation screenshots yet.

![Actual admin dashboard with sidebar navigation](assets/screenshots/admin-dashboard.png)

Use the sidebar from top to bottom. Start with Dashboard for a summary, then move into the module group that matches the task:

- Operations - Shipment, customs entry, and container work.
- Finance and Releasing - Budgets, rates, expenses, liquidation, deposits, billing, and payments.
- Documents and Reporting - File storage, report exports, and legacy workbook imports.
- Administration - Master data, users, website inquiries, and audit trail.

![Actual shipments module screen](assets/screenshots/admin-shipments.png)

![Actual customs entries module screen](assets/screenshots/admin-customs-entries.png)

![Actual containers module screen](assets/screenshots/admin-containers.png)

Use Operations when encoding or monitoring the movement of shipments, customs entries, and containers.

![Actual releasing budgets module screen](assets/screenshots/admin-budgets.png)

![Actual rate master module screen](assets/screenshots/admin-rates.png)

![Actual billing and payments module screen](assets/screenshots/admin-billings.png)

Use Finance and Releasing when preparing budgets, approving or disbursing funds, recording expenses, closing liquidations, monitoring deposits, or tracking client billing.

![Actual documents module screen](assets/screenshots/admin-documents.png)

![Actual reports module screen](assets/screenshots/admin-reports.png)

Use Documents and Reporting when uploading shipment files, downloading stored documents, exporting reports, or importing legacy workbook data.

![Actual master data module screen](assets/screenshots/admin-master-data.png)

![Actual users and roles module screen](assets/screenshots/admin-users.png)

Use Administration when maintaining dropdown lists, creating users, checking public website inquiries, or reviewing the audit trail.

### 3.6 Mobile Menu

On smaller screens:

1. Tap the menu button in the top bar.
2. Select the module from the sidebar.
3. Tap outside the menu or use the toggle again to close it.

## 4. Roles and Permissions

### 4.1 Admin

Admin users have full access to all modules and administrative functions.

Admin users can:

- Manage users and roles.
- Maintain master data.
- Access all operations, finance, HR, reports, imports, inquiries, and audit logs.
- Create, edit, approve, disburse, upload, import, export, and review records depending on the module workflow.

### 4.2 Operations

Operations users focus on shipment and customs operation records.

Typical access:

- Dashboard
- Shipments
- Customs Entries
- Containers
- Documents
- Reports
- Legacy Excel Import

### 4.3 Customs Releasing

Customs releasing users focus on customs progress, releasing batches, and budget preparation.

Typical access:

- Dashboard
- Shipments view
- Customs Entries
- Containers view
- Releasing Budgets view, create, and edit
- Rate Master view
- Releasing Batches
- Actual Expenses view
- Documents
- Reports
- Legacy Excel Import

### 4.4 Finance Billing

Finance billing users focus on approval, funds, liquidation, deposits, billing, and financial reports.

Typical access:

- Dashboard
- Shipments view
- Customs Entries view
- Releasing Budgets view, approve, and disburse
- Rate Master view
- Releasing Batches view
- Actual Expenses
- Liquidations
- Container Deposits
- Billing and Payments
- Reports

### 4.5 HR

HR users focus on employee records, attendance, deductions, payroll, and payslips.

Typical access:

- Dashboard
- Employees
- Attendance
- Deductions
- Payroll and Payslips
- Face Enrollment

### 4.6 Viewer

Viewer users have monitoring access only.

Typical access:

- Dashboard
- Shipments view
- Customs Entries view
- Containers view
- Releasing Budgets view
- Container Deposits view
- Billing view
- Reports view

Viewer users cannot normally create, edit, delete, approve, disburse, or post transactions.

## 5. General Screen Controls

### 5.1 Tables

Most modules use tables to list records. Common table actions include:

- Search by keyword.
- Filter by status or related record.
- Open record details by clicking a linked reference.
- Use pagination to move through results.
- Use action buttons such as View, Edit, Download, or Delete when allowed.

### 5.2 Forms

When creating or editing a record:

1. Fill in all required fields.
2. Select values from dropdowns when available.
3. Check dates, amounts, and linked records before saving.
4. Submit the form.
5. Review success or validation messages.

### 5.3 Required Fields and Validation

If the system rejects a form:

- Read the validation message.
- Complete missing required fields.
- Correct invalid dates, numbers, emails, or duplicate references.
- Submit again.

### 5.4 Deleting and Deactivating

Some records are deleted. Some master records are only deactivated. Deactivation keeps historical transactions safe while removing the option from active dropdowns.

System-defined workflow options cannot be deactivated when the system depends on them.

## 6. Operations Modules

### 6.1 Shipments

Purpose: The Shipment module is the starting point for most brokerage transactions. It stores the bill of lading and shipment-level information.

Common fields:

- B/L number
- Shipment reference
- Consignee
- Consignor or shipper
- Shipping line
- ETA
- Arrival date
- Commodity
- Destination port
- Delivery location
- Shipment status

To create a shipment:

1. Open Shipments / B-L.
2. Click New Shipment.
3. Enter the B/L and shipment details.
4. Select consignee, consignor, shipping line, and port where applicable.
5. Choose shipment status.
6. Save the shipment.

To search shipments:

1. Open Shipments / B-L.
2. Enter a keyword such as B/L number, entry number, consignee, or commodity.
3. Optionally select a status.
4. Click Filter.
5. Click Reset to clear filters.

To view a shipment:

1. Open Shipments / B-L.
2. Click the B/L number or View.
3. Review linked customs entries, documents, and related information.

Important:

- One shipment can have multiple customs entries.
- Billing can be linked to the shipment.
- Documents can be uploaded and linked to shipments.

### 6.2 Customs Entries

Purpose: Tracks each customs entry from filing through release, pull-out, delivery, and closure.

Common fields:

- Linked shipment
- Entry number
- Split label, if applicable
- Port
- Selectivity
- Date filed
- Current status
- Current workflow stage
- Customs personnel
- Container links
- Deadline dates
- Release, pull-out, and delivery dates

To create a customs entry:

1. Open Customs Entries.
2. Click the create button.
3. Select the shipment.
4. Enter the entry number.
5. Add split label if the entry is part of a split case.
6. Select port and selectivity.
7. Enter filing and operational dates.
8. Save the entry.

To update stage:

1. Open a customs entry.
2. Review the current stage.
3. Select the next available stage.
4. Submit the stage update.

Standard stage flow:

1. FILED
2. REGISTERED
3. X-RAY or SELECTED
4. ASSESSED
5. REQUIREMENTS or PAID
6. CARGO CONTROL
7. RELEASED
8. PULLED OUT
9. DELIVERED
10. CLOSED

Important controls:

- Requirements may need to be completed before moving forward.
- Deposits must be refunded or marked not required before final closure when applicable.
- The system records workflow and record changes for accountability.

### 6.3 Customs Requirements

Purpose: Tracks entry-specific requirements that must be completed, waived, or monitored.

To add a requirement:

1. Open the customs entry.
2. Go to the requirements area.
3. Choose requirement type.
4. Enter title, owner, due date, and notes.
5. Save the requirement.

To update a requirement:

1. Open the customs entry.
2. Find the requirement.
3. Change status.
4. Add notes when needed, especially for waived requirements.
5. Save.

Common use:

- IAS requirements
- PDEA requirements
- Payment-stage requirements
- Supporting document follow-ups
- Other customs clearance conditions

### 6.4 Containers

Purpose: Stores and tracks physical containers.

Common fields:

- Container number
- Size
- Type
- Status
- Linked customs entries

To create a container:

1. Open Containers.
2. Click Container.
3. Enter container number.
4. Select size and type.
5. Set status.
6. Save.

Important:

- A physical container can be linked to more than one customs entry.
- This supports split-entry cases.
- Avoid creating duplicate container records for the same physical container.
- After a linked customs entry or shipment is closed, the container number and size cannot be changed because they are part of the closed-job history.
- A deposit linked to an open customs entry remains valid even when the same physical container is also linked to a closed entry.

## 7. Finance and Releasing Modules

### 7.1 Releasing Budgets

Purpose: Prepares estimated releasing costs for a customs entry.

Budget records include:

- Customs entry
- Budget number
- Budget lines
- Charge type
- Unit
- Quantity
- Unit rate
- Rate snapshot
- Total budget
- Status
- Disbursement records

To generate a releasing budget:

1. Open Releasing Budgets.
2. Click Generate Budget.
3. Select a customs entry.
4. Select one or more charge types.
5. Submit the form.
6. Review generated lines.
7. Add or remove lines while the budget is still in draft.

To submit a budget:

1. Open the budget.
2. Review all budget lines and totals.
3. Click Submit when ready.
4. The budget moves to FOR APPROVAL.

To approve a budget:

1. Open a budget with status FOR APPROVAL.
2. Review totals, lines, and entry details.
3. Click Approve.
4. The budget moves to APPROVED.

To return or reject a submitted budget:

1. Open a budget with status FOR APPROVAL.
2. Finance may select Return for Correction and provide a reason, or Reject Budget and provide a reason.
3. A returned budget can be edited and submitted again.
4. A rejected budget is final and may satisfy the budget prerequisite for customs-entry closure.

To disburse funds:

1. Open an approved budget.
2. Enter amount and disbursement date.
3. Save the disbursement.
4. The system records released funds against the budget.

Important:

- Budget creation and editing are separate from approval and disbursement.
- Rate snapshots preserve historical calculations even if Rate Master changes later.
- Lines cannot be changed after approval or funding. Reconcile any correction through the review workflow rather than editing approved records.
- Closed customs entries and shipments cannot receive new budgets or operational/financial changes through normal routes or workbook imports.

### 7.2 Releasing Batches

Purpose: Groups customs entries by releasing period or operational batch.

To create a batch:

1. Open Releasing Batches.
2. Click New Releasing Batch.
3. Enter batch code.
4. Enter date range.
5. Set status.
6. Save.

To manage batch entries:

1. Open the batch.
2. Add or sync customs entries.
3. Save changes.

Common use:

- Weekly releasing monitoring
- Grouping entries for operational coordination
- Reporting by batch period

### 7.3 Rate Master

Purpose: Stores approved rates and costing rules used by releasing budgets.

Common fields:

- Charge type
- Port
- Container size
- Selectivity
- Unit
- Amount
- VAT rate
- VAT inclusive setting
- Effective from
- Effective to
- Active or inactive status

Supported units:

- FIXED
- PER ENTRY
- PER CONTAINER
- PER DAY
- PER CBM
- PER RT
- PER PACKAGE

To create a rate:

1. Open Rate Master.
2. Click Rate.
3. Select charge type.
4. Select port, container size, and selectivity if the rate is specific.
5. Select unit.
6. Enter amount and effective date.
7. Set VAT details if applicable.
8. Save.

Best practices:

- Use clear effective dates.
- End old rates instead of overwriting historical meaning.
- Review charge type and port carefully before saving.
- For PER DAY storage charges, an extension replaces the original free-storage deadline. Charges start after the effective deadline and stop at the earlier of actual pull-out or today; future estimated days are not included.

### 7.4 Actual Expenses

Purpose: Records the real expenses incurred for customs entries.

Common fields:

- Customs entry
- Related budget, if applicable
- Charge type
- Amount
- Expense date
- Reference or notes

To record an expense:

1. Open Actual Expenses.
2. Click New Expense.
3. Select customs entry.
4. Select budget if related.
5. Select charge type.
6. Enter amount and expense date.
7. Add remarks or reference.
8. Save.

Important:

- Expenses are used during liquidation.
- Link expenses to the correct customs entry.
- Finance should review expense dates and amounts before closing liquidation.

### 7.5 Liquidations

Purpose: Compares released funds with actual expenses and closes the financial side of a releasing budget.

Liquidation tracks:

- Total budget
- Disbursements
- Actual expenses
- Variance
- Additional releasing
- Reimbursement
- Cash return
- Settlement status
- Liquidation status

Status flow:

1. DRAFT
2. FOR REVIEW
3. LIQUIDATED
4. CLOSED

To review liquidation:

1. Open Liquidations.
2. Select a budget.
3. Review disbursements and actual expenses.
4. Enter additional releasing if needed.
5. Add notes when required.
6. Move the liquidation to the next status when ready.

To settle reimbursement or cash return:

1. Open the liquidation record.
2. Review pending settlement.
3. Choose reimbursement or cash return settlement action.
4. Save the settlement.

Important:

- At least one fund disbursement is required before liquidation review.
- All required deposit and settlement conditions must be cleared before final closure.

### 7.6 Container Deposits

Purpose: Tracks deposits related to containers and customs entries.

Common fields:

- Customs entry
- Container
- Shipping line
- Amount
- Status
- Paid date
- For refund date
- Refunded date
- Refund amount
- Reference details

Statuses:

- NOT REQUIRED
- REQUIRED
- PAID
- FOR REFUND
- FOLLOW-UP
- REFUNDED

To create a deposit record:

1. Open Container Deposits.
2. Click New Deposit.
3. Select customs entry or container.
4. Enter shipping line and amount.
5. Set status.
6. Save.

To update deposit status:

1. Open Container Deposits.
2. Find the deposit.
3. Open or edit the record.
4. Update the status using the allowed next action.
5. Save.

Important:

- Deposit status affects customs entry closure.
- Mark deposits accurately to avoid missed refunds.

### 7.7 Billing and Payments

Purpose: Tracks client invoices, amounts billed, payments, and balances.

Billing records include:

- Invoice number
- Billing date
- Due date
- Shipment
- Customs entry
- Amount
- Payment records
- Balance
- Status

Billing statuses:

- PENDING
- PARTIAL
- PAID
- CANCELLED

To create a billing record:

1. Open Billing and Payments.
2. Click Billing.
3. Select shipment.
4. Select customs entry if applicable.
5. Enter invoice number, billing date, due date, and amount.
6. Set status.
7. Save.

To record a payment:

1. Open the billing record.
2. Go to the payment section.
3. Enter payment amount and date.
4. Select payment method and bank if applicable.
5. Enter reference number.
6. Save payment.

Important:

- The system shows amount, paid amount, balance, and payment status.
- Recording payment accurately helps finance monitor collections.
- An invoice cannot be reduced below payments already received. Workbook imports apply the same check and will report a row conflict rather than lowering the invoice.
- Closed entries and shipments cannot receive new invoices or payments, or have existing billing records changed.

## 8. Documents and Reporting

### 8.1 Documents

Purpose: Stores shipment-related files in the system.

Allowed file types:

- PDF
- XLSX
- XLS
- CSV
- DOC
- DOCX
- JPG
- JPEG
- PNG

Maximum upload size: 15 MB per file.

To upload a document:

1. Open Documents.
2. Select the related shipment.
3. Choose document type.
4. Select the file.
5. Save or upload.

To download a document:

1. Open Documents.
2. Find the file.
3. Click Download.

Best practices:

- Use clear document types.
- Upload final versions when possible.
- Avoid uploading duplicate files unless the new file is a revised version.
- Documents linked to completed or waived requirements are retained and cannot be deleted. Documents associated with a closed job also cannot be changed through the normal workflow.

### 8.2 Reports

Purpose: Provides filtered operational and financial reports.

Reports may include:

- Shipment monitoring
- Customs entries
- Releasing budgets
- Actual expenses
- Container deposits
- Billing and payments

To use reports:

1. Open Reports / Export.
2. Select report filters such as date range, consignee, shipping line, port, selectivity, status, or batch.
3. Review results.
4. Export as CSV or XLSX if permitted.

Best practices:

- Apply date filters before exporting large reports.
- Use XLSX for spreadsheet review.
- Use CSV for system imports or lightweight data exchange.

### 8.3 Legacy Excel Import

Purpose: Imports or migrates data from existing workbooks in a controlled way.

Supported import profiles:

- Incoming Shipments Data
- 2026 MNL Shipments
- Container Deposit Status
- Davao Storage and Detention
- Releasing Budget and Monitoring

Import process:

1. Open Legacy Excel Import.
2. Select the correct import profile.
3. Upload the workbook.
4. Click Analyze.
5. Review preview, warnings, and validation issues.
6. Commit only after confirming the analysis is correct.

Important:

- Analyze does not finalize records.
- Commit saves valid records.
- Use the correct workbook profile to avoid incorrect mapping.
- The preview identifies rows matching existing customs entries or legacy budgets. Changed releasing rows reconcile into the existing draft budget; approved or otherwise reviewed budgets are not overwritten.
- In a corrected releasing workbook, a charge amount explicitly set to zero removes that charge from the draft budget; a blank cell leaves the existing charge unchanged.
- Imports cannot change closed jobs or reduce invoices below recorded payments. Review row conflicts before using a corrected workbook.

## 9. Human Resources Modules

### 9.1 Employees

Purpose: Stores employee master records used by attendance, face enrollment, deductions, and payroll.

Common fields:

- Employee number
- First name
- Last name
- Contact details
- Hire date
- Job title
- Employment status
- Basic monthly salary
- Assigned latitude and longitude
- Attendance radius
- Shift settings

To create an employee:

1. Open Employees.
2. Click New Employee.
3. Enter employee number and personal details.
4. Enter hire date, job title, and employment status.
5. Enter salary details.
6. Enter assigned location settings if attendance kiosk will be used.
7. Save.

Employment statuses:

- ACTIVE
- INACTIVE
- TERMINATED

### 9.2 Face Enrollment

Purpose: Registers an employee's face template and assigned location for attendance kiosk verification.

To enroll a face profile:

1. Open Employees.
2. Open the employee record.
3. Open Face Enrollment.
4. Allow camera access.
5. Capture the required face samples.
6. Confirm assigned location name, latitude, longitude, and radius.
7. Save enrollment.

To remove enrollment:

1. Open the employee's Face Enrollment page.
2. Use the delete or remove action.
3. Confirm removal.

Important:

- Face enrollment is required before kiosk attendance can work.
- Location settings must match the actual work site.

### 9.3 Attendance

Purpose: Reviews or manually records employee attendance.

To record attendance manually:

1. Open Attendance.
2. Click Record Attendance.
3. Select employee.
4. Select work date and status.
5. Enter time-in and time-out when status is PRESENT.
6. Enter break, late, or undertime minutes if applicable.
7. Save.

Common attendance statuses are defined by the system and shown in the form.

### 9.4 Deductions

Purpose: Tracks employee deductions for payroll.

Deduction records include:

- Employee
- Deduction type
- Description
- Amount
- Frequency
- Effective date
- Active status

To create a deduction:

1. Open Deductions.
2. Click New Deduction.
3. Select employee.
4. Select deduction type and frequency.
5. Enter description, amount, and effective date.
6. Set active status.
7. Save.

### 9.5 Payroll and Payslips

Purpose: Generates payroll runs and payslips using employee records, attendance, and deductions.

To generate payroll:

1. Open Payroll and Payslips.
2. Click Generate Payroll.
3. Enter period start and period end.
4. Enter pay date.
5. Submit.
6. Review generated employee payroll items.

To adjust payroll items:

1. Open the payroll run.
2. Edit employee item values such as basic pay, overtime pay, or allowances if permitted.
3. Save changes.

To advance payroll status:

1. Open the payroll run.
2. Select the next payroll status.
3. Submit.

To view a payslip:

1. Open the payroll run.
2. Find the employee item.
3. Click Payslip.

Important:

- At least one active employee is required to generate payroll.
- Pay date must be on or after the payroll period end.
- Duplicate payroll periods are not allowed.

## 10. Administration Modules

The Administration section is visible to admin users.

### 10.1 Master Data

Purpose: Maintains reusable reference lists used across the system.

Master data types:

- Consignees
- Consignors / Shippers
- Shipping Lines
- Destination Ports
- Banks
- Selectivity
- Operational Statuses
- Trucking Providers
- Payment Methods
- Charge Types
- Customs Personnel

To create master data:

1. Open Master Data.
2. Select the master data type.
3. Click New.
4. Fill in required fields.
5. Save.

To edit master data:

1. Open Master Data.
2. Select the master data type.
3. Search or filter the list.
4. Click Edit.
5. Update details.
6. Save.

To deactivate master data:

1. Open the record.
2. Use the delete or deactivate action if available.
3. Confirm.

Important:

- Deactivation is safer than deletion for records used by old transactions.
- System-defined selectivity and workflow status records may be protected.
- Keep names consistent to avoid duplicate dropdown options.

### 10.2 Users and Roles

Purpose: Manages staff accounts and role-based access.

User fields:

- Name
- Email
- Password
- Role
- Active status

To create a user:

1. Open Users and Roles.
2. Click New User.
3. Enter name and email.
4. Select role.
5. Set active status.
6. Enter password.
7. Save.

To update a user:

1. Open Users and Roles.
2. Click Edit beside the user.
3. Update name, email, role, active status, or password.
4. Leave password blank if it should not be changed.
5. Save.

To deactivate a user:

1. Open the user's edit page.
2. Set active status to inactive.
3. Save.

Best practices:

- Give users the lowest role that fits their work.
- Deactivate users who no longer need system access.
- Do not share accounts between employees.

### 10.3 Website Inquiries

Purpose: Stores and manages inquiries submitted through the public Contact page.

Inquiry statuses:

- NEW
- IN PROGRESS
- RESOLVED

To review inquiries:

1. Open Website Inquiries.
2. Review sender, subject, message, and date received.
3. Update status when work begins or is completed.
4. Save.

Best practices:

- Move new inquiries to IN PROGRESS after a staff member starts handling them.
- Mark as RESOLVED only after the inquiry has been answered.

### 10.4 Audit Trail

Purpose: Shows system activity for accountability.

Audit records may show:

- User who made the change
- Record type
- Record ID
- Action performed
- Old values
- New values
- Date and time
- IP address or browser details when available

To use the audit trail:

1. Open Audit Trail.
2. Search or filter by user, record, or action if available.
3. Review changes.
4. Use audit details to verify who changed a record and when.

Important:

- Audit logs are for review and accountability.
- Password hashes and sensitive hidden values should not be used as normal report data.

## 11. Common End-to-End Workflows

### 11.1 New Shipment to Customs Entry

1. Operations creates the shipment.
2. Operations or customs staff creates one or more customs entries under the shipment.
3. Staff links containers to the entry.
4. Staff updates selectivity, port, dates, and customs personnel.
5. Staff tracks requirements and advances workflow stages.

### 11.2 Budget to Disbursement

1. Customs releasing opens Releasing Budgets.
2. A budget is generated for the customs entry.
3. Budget lines are reviewed and adjusted while in draft.
4. The budget is submitted for approval.
5. Finance reviews and approves the budget.
6. Finance records disbursement amounts and dates.

### 11.3 Expense to Liquidation

1. Staff records actual expenses as costs are incurred.
2. Finance opens Liquidations for the related budget.
3. Finance compares budget, disbursements, and actual expenses.
4. Finance records additional releasing, reimbursement, or cash return if needed.
5. Finance advances the liquidation status to final closure after conditions are met.

### 11.4 Container Deposit Monitoring

1. Staff creates deposit records for entries or containers.
2. Finance updates status from REQUIRED to PAID.
3. When refund processing starts, status moves to FOR REFUND or FOLLOW-UP.
4. Once received, status moves to REFUNDED.
5. Entries can proceed to closure when deposit conditions are cleared.

### 11.5 Client Billing and Payment

1. Finance creates billing record linked to shipment and entry if applicable.
2. Finance enters invoice date, due date, and amount.
3. Client payments are posted against the billing record.
4. System updates paid amount, balance, and status.
5. Reports can be exported for collection monitoring.

### 11.6 Public Inquiry Handling

1. Visitor submits Contact form.
2. Inquiry appears in Website Inquiries.
3. Admin reviews the message.
4. Admin changes status to IN PROGRESS.
5. After response, admin changes status to RESOLVED.

### 11.7 HR Attendance and Payroll

1. HR creates active employee records.
2. HR enrolls face profile and work location.
3. Employee uses Attendance Kiosk for timekeeping.
4. HR reviews attendance records.
5. HR records deductions.
6. HR generates payroll.
7. HR reviews payroll items and payslips.

## 12. Troubleshooting

### 12.1 Menu Item Is Missing

Likely causes:

- Your role does not have permission for that module.
- Your account is inactive or not fully configured.
- You are logged in with a different user account.

What to do:

1. Confirm you are using the correct account.
2. Ask an admin to check your role.
3. Ask an admin to confirm your user is active.

### 12.2 Cannot Save a Form

Likely causes:

- Required field is missing.
- Date format is invalid.
- Amount must be numeric.
- A reference number already exists.
- Selected status is not allowed.

What to do:

1. Read the validation message.
2. Correct the highlighted field.
3. Save again.

### 12.3 Cannot Advance Customs Entry Stage

Likely causes:

- The selected stage is not an allowed next stage.
- Requirements are incomplete.
- Deposit conditions are not cleared.
- The entry is already closed.

What to do:

1. Review current stage.
2. Complete pending requirements.
3. Check deposit status.
4. Try the next allowed stage only.

### 12.4 Cannot Close Liquidation

Likely causes:

- No disbursement was recorded.
- Expenses are incomplete.
- Reimbursement or cash return is pending.
- Container deposit conditions are still open.

What to do:

1. Review disbursements.
2. Review actual expenses.
3. Settle reimbursement or cash return.
4. Confirm deposits are refunded or not required.

### 12.5 Upload Fails

Likely causes:

- File type is not allowed.
- File is larger than 15 MB.
- Internet connection was interrupted.

What to do:

1. Confirm file type is PDF, XLSX, XLS, CSV, DOC, DOCX, JPG, JPEG, or PNG.
2. Compress or split large files.
3. Upload again.

### 12.6 Excel Import Has Errors

Likely causes:

- Wrong import profile selected.
- Workbook sheet names or columns do not match expected format.
- Required values are missing.
- Duplicate records need review.

What to do:

1. Review the analysis screen.
2. Fix workbook data if needed.
3. Upload and analyze again.
4. Commit only after warnings are understood.

### 12.7 Attendance Kiosk Fails

Likely causes:

- Camera permission denied.
- Location permission denied.
- Location accuracy is poor.
- Employee is outside the allowed radius.
- Face enrollment is missing or outdated.

What to do:

1. Allow camera and location permission.
2. Move to a better GPS location.
3. Try again.
4. Contact HR if the face profile needs re-enrollment.

## 13. Best Practices

### 13.1 Data Encoding

- Search before creating new master records.
- Use official B/L, entry, invoice, and container numbers.
- Keep dates accurate.
- Avoid duplicate records.
- Use notes fields for context when exceptions occur.

### 13.2 Finance Control

- Review budget lines before submission.
- Approve only after checking entry and budget details.
- Record disbursements on the actual release date.
- Record expenses promptly.
- Close liquidations only after settlements are complete.

### 13.3 Security

- Do not share user accounts.
- Use strong passwords.
- Log out on shared devices.
- Deactivate users who no longer need access.
- Review audit logs when investigating record changes.

### 13.4 Public Website Inquiries

- Review new inquiries daily.
- Move active cases to IN PROGRESS.
- Mark cases RESOLVED only after response.
- Keep company email settings updated so notifications can be delivered.

### 13.5 Master Data Maintenance

- Keep charge types, ports, shipping lines, and consignees clean.
- Deactivate old options instead of deleting transaction history.
- Review rate effective dates before generating budgets.
- Protect workflow statuses from unnecessary changes.

## 14. Quick Reference

### Public Website

- Home - Company introduction.
- About Us - Company profile.
- Services - Offered services.
- Contact - Visitor inquiry form.
- Login - Staff access.
- Attendance Kiosk - Employee timekeeping with face and location verification.

### Main Admin Modules

- Dashboard - Executive and operations summary.
- Shipments / B-L - Shipment registry.
- Customs Entries - Customs workflow tracking.
- Containers - Physical container tracking.
- Releasing Budgets - Estimated releasing costs and approval flow.
- Releasing Batches - Group entries by operational batch.
- Rate Master - Costing rules and tariff maintenance.
- Actual Expenses - Real operating expenses.
- Liquidations - Budget-versus-actual closing.
- Container Deposits - Deposit and refund monitoring.
- Billing and Payments - Client invoices and payments.
- Documents - Shipment file storage.
- Reports / Export - CSV and XLSX reports.
- Legacy Excel Import - Controlled workbook import.
- Employees - HR employee records.
- Attendance - Attendance review and manual entries.
- Deductions - Employee deduction records.
- Payroll and Payslips - Payroll generation and payslip viewing.
- Master Data - Reference list maintenance.
- Users and Roles - Staff account management.
- Website Inquiries - Public contact messages.
- Audit Trail - Activity review.

## 15. Recommended Training Flow

For new users:

1. Start with login, logout, sidebar navigation, and dashboard.
2. Explain roles and why some modules may be hidden.
3. Train operations staff on Shipments, Customs Entries, and Containers.
4. Train releasing staff on Budgets, Batches, Rate Master, and Expenses.
5. Train finance staff on Approval, Disbursement, Liquidation, Deposits, Billing, and Reports.
6. Train HR staff on Employees, Face Enrollment, Attendance, Deductions, Payroll, and Kiosk use.
7. Train admins on Master Data, Users, Website Inquiries, and Audit Trail.
8. End with common troubleshooting and best practices.

## 16. Support Checklist

When asking for support, provide:

- Your user name or email.
- Module name.
- Record number, such as B/L, entry number, budget number, invoice number, or employee number.
- Screenshot or exact error message.
- What action you were trying to perform.
- Date and time the issue happened.

Providing these details helps the administrator or developer find the issue faster.
