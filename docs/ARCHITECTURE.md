# Architecture

## Core relationship

```mermaid
erDiagram
    SHIPMENTS ||--o{ CUSTOMS_ENTRIES : has
    CUSTOMS_ENTRIES }o--o{ CONTAINERS : links
    CUSTOMS_ENTRIES ||--o{ BUDGET_REQUESTS : budgets
    BUDGET_REQUESTS ||--o{ BUDGET_LINES : contains
    BUDGET_REQUESTS ||--o{ DISBURSEMENTS : funds
    BUDGET_REQUESTS ||--o{ ACTUAL_EXPENSES : reconciles
    BUDGET_REQUESTS ||--o| LIQUIDATIONS : closes
    CUSTOMS_ENTRIES ||--o{ CONTAINER_DEPOSITS : tracks
    SHIPMENTS ||--o{ BILLINGS : billed
    BILLINGS ||--o{ BILLING_LINES : itemizes
    BILLINGS ||--o{ PAYMENTS : receives
    RELEASING_BATCHES }o--o{ CUSTOMS_ENTRIES : groups
```

The physical container is not owned by one customs entry. The pivot table `customs_entry_container` permits a shared physical container in split-entry cases such as **C-29144 (SPLIT A)** and **C-29175 (SPLIT B)**.

## Workflow

New Shipment → B/L + Containers → Customs Entry / Split Entries → Selectivity → Releasing Budget → Budget Approval → Cash Release → BOC/E-Trade → Examiner → Appraiser → Requirements / IAS / PDEA → Payment → Cargo Control → Release → Pull Out → Delivery → Actual Expenses → Liquidation → Reimbursement / Cash Return → Container Deposit Refund → Client Billing → Closed.

## Financial design

`rates` holds effective-dated tariffs. `budget_lines` stores a rate snapshot so a later rate change does not alter an approved historical budget.

`actual_expenses` are linked to the customs entry and optionally to a budget request. `liquidations` calculate total budget, released funds, actual spend, additional releasing, reimbursement, cash return and variance. Liquidations advance sequentially through DRAFT, FOR REVIEW, LIQUIDATED and CLOSED. Reimbursement and cash-return values are server-calculated and their settlements must be recorded before closure.

## Audit design

Core models use the `Auditable` trait. Creates, updates and deletes write to `activity_logs`, including old/new values and the responsible authenticated user.

## LCL / CBM

`customs_entries.cargo_quantity` and `cargo_quantity_unit` retain LCL/CBM/RT/package quantities that cannot be derived from physical FCL containers. The rate engine uses this field for `PER CBM` rates.
