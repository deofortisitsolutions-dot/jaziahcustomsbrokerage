# Jaziah Customs Brokerage System Manual

## 1. Purpose of the System

The Jaziah Customs Brokerage system is a web-based operations, customs releasing, finance, billing, document, reporting, and HR management system. It replaces scattered spreadsheets with one connected database where shipments, customs entries, containers, budgets, expenses, liquidations, deposits, billings, documents, and audit logs are linked together.

The system has two major sides:

- Public website: Company-facing pages for visitors, service information, contact inquiries, staff login, and attendance kiosk access.
- Admin operations system: Secure internal modules for shipment monitoring, customs processing, releasing budgets, billing, reports, HR, users, and system administration.

## 2. Public Website

### Home Page

The home page introduces Jaziah Customs Brokerage and presents the company as a customs brokerage and logistics service provider. It gives visitors a first impression of the company and directs them to key pages such as About, Services, Contact, and Login.

### About Page

The About page explains the company's identity, background, and service commitment. This page is meant for clients who want to understand who the company is before sending an inquiry or doing business.

### Services Page

The Services page lists the customs brokerage and logistics-related services offered by the company. It helps potential clients understand what Jaziah can handle, such as import processing, customs documentation, releasing coordination, container monitoring, and related logistics support.

### Contact Page

The Contact page allows visitors to submit inquiries. Submitted inquiries are stored in the admin side under Contact Inquiries. This prevents client messages from being lost and gives administrators a place to review, update, and track inquiry status.

### Login Page

The Login page is for authorized staff only. After logging in, the user is redirected to the internal dashboard and can access modules based on their role.

### Attendance Kiosk

The attendance kiosk is a public no-login page for employee attendance. It supports face enrollment verification and geolocation rules. Employees do not need to type an account password at the kiosk. HR first enrolls an employee's face profile and assigned work location, then the kiosk verifies attendance attempts against those rules.

## 3. User Roles and Access

The system uses roles so each department only sees and controls the modules relevant to their work.

### Admin

Admin users have full access to all modules. They can manage users, master data, shipments, customs entries, budgets, billing, reports, HR, contact inquiries, and audit logs.

### Operations

Operations users focus on shipment and container handling. They can manage shipments, customs entries, containers, documents, imports, and reports.

### Customs / Releasing

Customs and releasing users focus on customs workflow, releasing batches, budgets, documents, and import monitoring. They can create and edit releasing budgets but do not have the same finance approval authority unless granted by permissions.

### Finance / Billing

Finance and billing users focus on budget approval, fund release, expenses, liquidation, container deposits, billing, payments, and financial reports.

### HR

HR users manage employees, attendance, face enrollment, deductions, payroll, and payslips.

### Viewer

Viewer users have read-only access to selected operational and financial screens. They can monitor information but cannot create, edit, approve, delete, or post transactions.

## 4. Main Admin Dashboard

The dashboard is the internal landing page after login. It summarizes the condition of the business records in one place.

Typical dashboard information includes:

- Shipment and customs processing status
- Pending or active customs entries
- Budget and financial monitoring
- Billing and payment status
- Deadline alerts
- Operational KPIs and trends

The dashboard is useful for owners and managers because it gives a quick overview before checking detailed modules.

## 5. Shipment Module

The Shipment module is the starting point for most operational records.

It stores details such as:

- B/L number
- Shipment reference
- Consignee
- Consignor or shipper
- Shipping line
- ETA
- Commodity
- Destination port
- Delivery location
- Shipment status

How it relates to other modules:

- One shipment can have one or more customs entries.
- Billing is connected to the shipment.
- Uploaded documents can be connected to shipment records.
- Reports use shipment details for filtering and export.

Client explanation:

This module is the digital version of the incoming shipment log. Once a shipment is encoded, the rest of the operations can be connected to it, avoiding repeated encoding across separate spreadsheets.

## 6. Customs Entry Module

The Customs Entry module tracks the actual customs processing record for a shipment.

It stores details such as:

- Entry number
- Linked shipment
- Port
- Selectivity
- Filing date
- Customs status
- Current workflow stage
- Release, pull-out, and delivery dates
- Examiner and appraiser information
- Operational notes
- LCL or quantity-based cargo information when applicable

Workflow stages may include customs filing, assessment, requirements, payment, cargo control, release, pull-out, and delivery.

How it relates to other modules:

- Belongs to a shipment.
- Links to one or more physical containers.
- Can have releasing budgets.
- Can have actual expenses.
- Can have container deposits.
- Can be grouped into releasing batches.
- Can have customs requirements and completion tracking.

Client explanation:

This module is where staff monitor the progress of each customs entry from filing to delivery. It shows where the entry currently stands and what still needs to be completed.

## 7. Container Module

The Container module is the master list of physical containers.

It stores:

- Container number
- Container size
- Related customs entries

Important design:

A container is not limited to one customs entry. The system allows one physical container to be linked to multiple customs entries. This supports split-entry cases where one B/L or container group is divided into separate customs entries.

How it relates to other modules:

- Containers connect to customs entries through a shared relationship.
- Container deposits can be tied to containers.
- Shipment and customs reports can show container details.

Client explanation:

This prevents duplicate container records and supports real brokerage scenarios where containers may be shared across split entries.

## 8. Customs Requirements Module

Customs requirements are tracked inside each customs entry.

Examples include:

- IAS requirements
- PDEA requirements
- Supporting documents
- Payment-stage requirements
- Other customs clearance conditions

The module tracks:

- Requirement name
- Assigned owner
- Due date
- Completion status
- Completion notes or evidence

How it relates to other modules:

- Requirements belong to a customs entry.
- Unresolved requirements can block later workflow actions such as payment completion.
- Requirement activity contributes to the audit trail.

Client explanation:

This prevents missed requirements and gives staff a checklist for each entry before it proceeds to the next stage.

## 9. Releasing Budget Module

The Releasing Budget module prepares estimated releasing costs for a customs entry.

It includes:

- Budget request header
- Budget lines
- Charge types
- Quantities
- Unit rates
- VAT settings
- Total budget
- Submission status
- Approval status
- Disbursement records

Budget lines can be generated from the Rate Master or manually added for valid one-time costs.

How it relates to other modules:

- A budget belongs to a customs entry.
- Budget lines can use rates from the Rate Master.
- Disbursements are recorded against approved budgets.
- Actual expenses and liquidations reconcile against the budget.

Client explanation:

This replaces manual budget computation sheets. The system computes expected releasing costs, supports approval, and keeps a record of released funds.

## 10. Rate Master Module

The Rate Master stores approved tariffs and costing rules.

It can store rates based on:

- Port
- Charge type
- Container size
- Selectivity
- Unit type
- Effective date
- Amount
- VAT settings

Supported units include:

- Fixed
- Per container
- Per day
- Per CBM
- Per RT
- Per package

Important design:

When a budget is generated, the system stores a snapshot of the rate used at that time. If the Rate Master changes later, old approved budgets do not change.

How it relates to other modules:

- Used by releasing budget generation.
- Connected to charge types and ports.
- Supports historical financial accuracy.

Client explanation:

This gives management control over tariff maintenance and prevents old transactions from changing when new rates are added.

## 11. Releasing Batch Module

The Releasing Batch module groups customs entries by releasing period or operational batch.

It stores:

- Batch name or reference
- Period covered
- Entries included in the batch
- Batch status

How it relates to other modules:

- A batch can contain multiple customs entries.
- Finance and releasing teams can use batches for monitoring weekly or periodic work.
- Reports can filter by releasing batch.

Client explanation:

This replaces separate weekly releasing workbooks and helps teams monitor groups of entries together.

## 12. Actual Expenses Module

The Actual Expenses module records real costs incurred during operations.

It stores:

- Customs entry
- Optional related budget
- Charge type
- Amount
- Expense date
- Remarks or reference

How it relates to other modules:

- Expenses belong to customs entries.
- Expenses may be linked to a budget.
- Liquidation uses actual expenses to compare budgeted versus actual cost.

Client explanation:

This is where staff encode what was actually spent, so management can compare released funds against real expenses.

## 13. Liquidation Module

The Liquidation module closes the financial side of a releasing budget.

It calculates and tracks:

- Total budget
- Released funds
- Actual expenses
- Variance
- Additional releasing
- Reimbursement
- Cash return
- Settlement status
- Liquidation status

The liquidation flow is controlled so records move in order:

Draft -> For Review -> Liquidated -> Closed

How it relates to other modules:

- Liquidation is based on a releasing budget.
- It uses actual expenses and disbursements.
- It records whether reimbursement or cash return has been settled.

Client explanation:

This module gives finance a clear closing process for every budget. It shows whether the company needs to release more money, collect reimbursement, or record returned cash.

## 14. Container Deposit Module

The Container Deposit module tracks deposits related to containers.

It stores:

- Customs entry
- Container
- Shipping line
- Amount
- Status
- Refund information
- Reference details

Common statuses may include pending, refunded, or other company-defined deposit states.

How it relates to other modules:

- Deposits are linked to customs entries and containers.
- Finance can monitor outstanding and refunded deposits.
- Reports can include deposit status.

Client explanation:

This helps the company monitor container deposits and avoid losing track of refunds.

## 15. Billing Module

The Billing module handles client billing and payment monitoring.

It stores:

- Billing header
- Client or shipment relationship
- Billing lines
- Amounts
- Payment records
- Billing status

Billing lines may include charges such as local charges, emergency fuel surcharge, customs duties, and other client billable items.

How it relates to other modules:

- Billing is linked to shipments.
- Payments are linked to billings.
- Reports summarize billing and collection status.

Client explanation:

This module separates company operational expenses from amounts billed to clients. It helps finance monitor unpaid, partially paid, and paid billings.

## 16. Documents Module

The Documents module stores shipment-related files privately.

Examples:

- Commercial Invoice
- Packing List
- Receipts
- Supporting customs documents
- Other shipment files

How it relates to other modules:

- Documents can be connected to shipment records.
- Authorized users can download files.
- Uploaded files are stored privately, not through a public generic storage URL.

Client explanation:

This centralizes important documents so staff do not need to search through local folders, email threads, or chat attachments.

## 17. Legacy Excel Import Module

The Legacy Excel Import module helps migrate or process existing workbook data.

Supported profiles include:

- Incoming Shipments Data
- 2026 MNL Shipments
- Container Deposit Status
- Davao Storage and Detention
- Releasing Budget and Monitoring

The process has two steps:

1. Analyze workbook: The system reads the file, previews data, and shows validation issues.
2. Commit import: Only after review does the system save valid records.

How it relates to other modules:

- Creates or updates shipments.
- Creates or updates customs entries.
- Reuses existing containers.
- Creates deposit records when applicable.
- Imports billing and operational data based on workbook mapping.

Client explanation:

This is a controlled migration tool. It does not blindly upload spreadsheets. It analyzes first, shows warnings, and only commits after review.

## 18. Reports Module

The Reports module provides filtered operational and financial reporting.

Report areas include:

- Shipment and customs monitoring
- Releasing budgets
- Actual expenses
- Container deposits
- Billing and payments

Reports can be exported as:

- CSV
- XLSX

Common filters include:

- Date range
- Consignee
- Shipping line
- Port
- Selectivity
- Status
- Releasing batch

Client explanation:

This module gives management export-ready reports without manually consolidating spreadsheets.

## 19. Master Data Module

The Master Data module stores reusable reference lists.

Examples:

- Consignees
- Consignors or shippers
- Shipping lines
- Ports
- Trucking providers
- Banks
- Payment methods
- Charge types
- Customs personnel
- Selectivity options
- Workflow statuses

How it relates to other modules:

- Shipments use consignees, consignors, shipping lines, and ports.
- Customs entries use ports, selectivity, workflow statuses, and customs personnel.
- Budgets and expenses use charge types.
- Billing and payments use payment methods and banks.

Client explanation:

Master Data keeps encoding consistent. Instead of typing different spellings of the same shipping line or consignee, users select from controlled lists.

## 20. Contact Inquiries Module

The Contact Inquiries module stores messages submitted from the public Contact page.

It stores:

- Sender details
- Message
- Inquiry status
- Date received

How it relates to other modules:

- It connects the public website to the admin side.
- Admin staff can review and update inquiry status.

Client explanation:

This makes the website actionable. Client inquiries become trackable admin records.

## 21. User Management Module

The User Management module controls staff accounts.

It stores:

- User name
- Email
- Password
- Role
- Active or inactive status

How it relates to other modules:

- Roles control module access.
- User activity can be captured in audit logs.
- Inactive users cannot log in.

Client explanation:

This allows management to control who can access sensitive operational and financial records.

## 22. Audit Log Module

The Audit Log records important create, update, and delete actions.

It stores:

- User who performed the action
- Record affected
- Old values
- New values
- Date and time
- IP address and user agent when available

Sensitive values such as password hashes are not exposed in audit details.

How it relates to other modules:

- Core records write audit entries.
- Admin users can review system activity.

Client explanation:

This gives accountability. If a record changes, management can see who changed it and when.

## 23. HR Employee Module

The HR Employee module stores employee profiles.

It stores:

- Employee details
- Employment information
- Work-site coordinates
- Geofence radius
- Shift settings
- Face enrollment status

How it relates to other modules:

- Attendance records belong to employees.
- Payroll calculations use employee records.
- Face enrollment supports attendance kiosk verification.

Client explanation:

This is the HR master list and the foundation for attendance and payroll.

## 24. Face Enrollment and Attendance Module

HR can enroll employee face templates and manage attendance records.

The attendance kiosk validates:

- Face match
- Liveness action
- Geolocation
- Location accuracy
- Assigned work radius

How it relates to other modules:

- Attendance belongs to employees.
- Payroll uses attendance records for work calculations.
- Attendance attempts can retain audit information such as distance and acceptance result.

Client explanation:

This reduces manual timekeeping and adds location-based attendance validation.

## 25. Deductions Module

The Deductions module records employee deductions.

It supports:

- Recurring deductions
- One-time deductions
- Deduction amount
- Effective period

How it relates to other modules:

- Deductions belong to employees.
- Payroll applies deductions when generating payroll items.

Client explanation:

This allows HR or accounting to manage loans, advances, penalties, or other employee deductions in a structured way.

## 26. Payroll Module

The Payroll module generates payroll runs and payslips.

It includes:

- Payroll period
- Employee payroll items
- Attendance-based values
- Deductions
- Net pay
- Payroll status
- Printable payslip

How it relates to other modules:

- Uses employees.
- Uses attendance records.
- Uses employee deductions.
- Generates payslips.

Client explanation:

This consolidates attendance and deductions into a payroll record for each period.

## 27. How the Main Modules Connect

The system follows this operational flow:

1. A shipment is created using B/L and client details.
2. One or more customs entries are created under the shipment.
3. Containers are linked to the customs entry.
4. Customs requirements and workflow stages are tracked.
5. A releasing budget is prepared using Rate Master values.
6. The budget is submitted, approved, and funded through disbursement.
7. Actual expenses are recorded as operations proceed.
8. Liquidation compares released funds against actual expenses.
9. Container deposits are monitored until refund or closure.
10. Client billing is prepared and payments are recorded.
11. Documents, reports, and audit logs support the full transaction history.

In simple terms:

Shipment -> Customs Entry -> Containers -> Budget -> Disbursement -> Expenses -> Liquidation -> Deposits and Billing -> Reports

## 28. Example Client Scenario

Example: A client has an incoming shipment with one B/L and three containers.

1. Operations encodes the shipment and B/L.
2. Customs staff creates the customs entry and links the three containers.
3. If the shipment is split, the same container can be linked to more than one customs entry.
4. Customs staff updates selectivity, stage, examiner, appraiser, and requirements.
5. Releasing staff generates a budget from the Rate Master.
6. Finance approves the budget and records fund disbursement.
7. Operations or finance records actual expenses as they happen.
8. Finance liquidates the budget and settles cash return or reimbursement.
9. Container deposits are tracked until refunded.
10. Billing prepares client charges and records payments.
11. Management exports reports for monitoring and review.

## 29. Management Benefits

The system provides:

- One source of truth for shipment and customs records
- Better monitoring of customs stages and deadlines
- Controlled budget approval and disbursement
- Actual expense and liquidation tracking
- Container deposit monitoring
- Client billing and payment visibility
- Private document storage
- Controlled user access by role
- Audit trail for accountability
- Exportable reports
- HR attendance and payroll support

## 30. Recommended Client Demonstration Flow

When presenting the system to a client, use this order:

1. Start with the public website to show company branding and contact inquiry flow.
2. Log in as an admin and show the dashboard.
3. Open Shipments and explain that this is the start of the operation.
4. Open a shipment and show linked customs entries.
5. Open a customs entry and explain workflow stages, requirements, and containers.
6. Show the Rate Master and explain how approved rates feed budgets.
7. Open a releasing budget and show budget lines, approval, and disbursement.
8. Show Actual Expenses and Liquidation to explain budget-versus-actual control.
9. Show Container Deposits and Billing for finance follow-through.
10. Show Documents and Reports.
11. Show User Roles and Audit Log for security and accountability.
12. If needed, show HR attendance, payroll, and the attendance kiosk as a separate HR workflow.

## 31. Short Explanation for Clients

The system starts from a shipment and follows the real brokerage process until billing and liquidation. Every related record is connected: customs entries, containers, releasing budgets, expenses, deposits, documents, billing, and reports. This reduces duplicate encoding, improves monitoring, and gives management better control over operations and finance.
