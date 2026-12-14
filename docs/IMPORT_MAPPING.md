# Legacy Excel Import Mapping

## Workbook 1 — 2026 Incoming Shipments

### `INCOMING SHIPMENTS DATA` (header row 3, data from row 4)

| Excel | Meaning | Target |
|---|---|---|
| A | Entry No. | customs_entries.entry_no / split_label |
| B | Date of Filing | customs_entries.date_filed |
| C | Container Qty | inferred through parsed containers / source context |
| D | Container Size | containers.size |
| E | Shipping Lines | shipping_lines + shipments.shipping_line_id |
| F | B/L No. | shipments.bl_no as text |
| G | Container No. | containers + customs_entry_container pivot |
| H | Commodity | shipments.commodity |
| I | Consignee | consignees |
| J | Shipper | consignors |
| K | ETA | shipments.eta |
| L | Port | ports / customs_entries.port_id |
| M | Selectivity | customs_entries.selectivity |
| N | Status | customs_entries.status |
| O | Delivery Location | shipments.delivery_location |
| P | Delivery Date | customs_entries.delivery_date |
| Q | Notations | shipment/entry notes |
| R | Local Charges / THC | billing line `LOCAL_CHARGES` |
| S | CONDEP | container_deposits |
| T | EFS | billing line `EFS` |
| W | Customs Duties Amount | billing line `CUSTOMS_DUTIES` |

### `2026 MNL SHIPMENTS`
Same operational mapping, with Local Charges at P, CONDEP at Q, EFS at R, Customs Amount at U, Billing Amount at X and Billing Status at Y.

### `CONDEP STATUS`
A–J map Entry, Date, Shipping Line, Consignee, B/L, Container, Qty, Amount, Status and Port into the normalized shipment / entry / container-deposit structure.

### `DAVAO- STORAGE & DETENTION`
B–V map Entry, Consignee, Consignor, Shipping Line, B/L, Port, Commodity, Qty, Size, Selectivity, Vessel, Storage Last Date, Extended Storage, DO Last Date, Detention Terms, Trucking, Released Date, Pull Out Date, Delivery Location, Status and Annotations.

## Workbook 2 — Releasing Budget & Monitoring

### `RELEASING`
Rows beginning at 6 are analyzed/imported for Entry No., Consignee, Consignor, B/L, Container list, Location/Port, Item Description, Container Quantity, Container Size, Selectivity and Delivery Location.

The workbook's financial formulas are replaced by the system's effective-dated Rate Master and Budget Lines rather than imported as spreadsheet formulas.

### Other workbook sheets represented by system modules

- `Rates` → Rate Master / automatic costing engine
- `ENVELOPE` → Releasing Batch + Fund Disbursement
- `BUDGET LIQUIDATION` → Budget / Actual / Liquidation
- `C29 Sample Computation` → PER BL / PER CBM / PER DAY rate units
- `GUIDE FOR PROCESSING` → Customs workflow and assignments
- `ODC UPDATES & PROCESS` → Customs Personnel master + examiner/appraiser routing
- `CI AND PL GUIDE` → Shipment Documents
