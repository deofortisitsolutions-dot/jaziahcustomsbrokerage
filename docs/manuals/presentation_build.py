from pathlib import Path
from pptx import Presentation
from pptx.util import Inches, Pt
from pptx.dml.color import RGBColor
from pptx.enum.text import PP_ALIGN
from pptx.enum.shapes import MSO_SHAPE

OUT = Path(r"C:\laragon\www\Jaziah_customs_brokerage\docs\manuals\presentations")
OUT.mkdir(parents=True, exist_ok=True)

NAVY = RGBColor(31, 49, 78)
BLUE = RGBColor(56, 111, 164)
ORANGE = RGBColor(229, 145, 54)
TEAL = RGBColor(53, 146, 143)
LIGHT = RGBColor(244, 247, 250)
TEXT = RGBColor(41, 52, 68)
WHITE = RGBColor(255, 255, 255)
GRAY = RGBColor(105, 116, 130)

def text_box(slide, x, y, w, h, text, size=20, color=TEXT, bold=False, align=PP_ALIGN.LEFT):
    box = slide.shapes.add_textbox(Inches(x), Inches(y), Inches(w), Inches(h))
    tf = box.text_frame
    tf.clear()
    tf.word_wrap = True
    p = tf.paragraphs[0]
    p.text = text
    p.font.name = "Aptos"
    p.font.size = Pt(size)
    p.font.color.rgb = color
    p.font.bold = bold
    p.alignment = align
    return box

def rect(slide, x, y, w, h, fill, radius=True):
    shape = slide.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE if radius else MSO_SHAPE.RECTANGLE,
                                   Inches(x), Inches(y), Inches(w), Inches(h))
    shape.fill.solid()
    shape.fill.fore_color.rgb = fill
    shape.line.fill.background()
    return shape

def title_slide(prs, title, subtitle):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    slide.background.fill.solid()
    slide.background.fill.fore_color.rgb = NAVY
    rect(slide, 0.7, 0.75, 0.12, 5.8, ORANGE, False)
    text_box(slide, 1.2, 1.55, 11.1, 1.2, title, 30, WHITE, True)
    text_box(slide, 1.2, 2.85, 10.4, 0.7, subtitle, 20, RGBColor(210, 221, 235))
    text_box(slide, 1.2, 6.55, 10.4, 0.3, "Jaziah Customs Brokerage | Shipment Management System", 10, RGBColor(210, 221, 235))

def section_slide(prs, number, title, subtitle):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    rect(slide, 0, 0, 13.333, 7.5, LIGHT, False)
    rect(slide, 0.7, 1.05, 1.15, 1.15, BLUE)
    text_box(slide, 0.7, 1.05, 1.15, 1.15, number, 24, WHITE, True, PP_ALIGN.CENTER)
    text_box(slide, 2.15, 1.15, 9.8, 0.7, title, 27, NAVY, True)
    text_box(slide, 2.15, 2.05, 9.8, 1.2, subtitle, 18, TEXT)
    text_box(slide, 0.7, 6.85, 11.7, 0.25, "Jaziah Customs Brokerage", 9, GRAY)

def content_slide(prs, title, bullets=None, cards=None, footer=""):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    slide.background.fill.solid()
    slide.background.fill.fore_color.rgb = LIGHT
    rect(slide, 0, 0, 13.333, 0.12, ORANGE, False)
    text_box(slide, 0.7, 0.45, 11.9, 0.55, title, 24, NAVY, True)
    if bullets:
        y = 1.35
        for i, bullet in enumerate(bullets, 1):
            rect(slide, 0.75, y, 0.55, 0.55, BLUE)
            text_box(slide, 0.75, y, 0.55, 0.55, str(i), 13, WHITE, True, PP_ALIGN.CENTER)
            text_box(slide, 1.55, y - 0.02, 10.8, 0.7, bullet, 17, TEXT)
            y += 0.85
    if cards:
        y = 1.45
        for card in cards:
            rect(slide, 0.75, y, 11.75, 0.92, WHITE)
            rect(slide, 0.75, y, 0.12, 0.92, card.get("color", TEAL), False)
            text_box(slide, 1.05, y + 0.12, 2.1, 0.35, card["label"], 14, card.get("color", TEAL), True)
            text_box(slide, 3.15, y + 0.12, 8.9, 0.5, card["text"], 15, TEXT)
            y += 1.08
    text_box(slide, 0.7, 7.05, 11.8, 0.22, footer or "Jaziah Customs Brokerage", 8, GRAY)
    return slide

def process_slide(prs, title, steps, tips=None):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    slide.background.fill.solid()
    slide.background.fill.fore_color.rgb = LIGHT
    rect(slide, 0, 0, 13.333, 0.12, ORANGE, False)
    text_box(slide, 0.7, 0.38, 11.8, 0.55, title, 23, NAVY, True)
    start_x = 0.75
    gap = 0.18
    card_w = 11.75 / len(steps)
    for i, step in enumerate(steps):
        x = start_x + i * (card_w + gap)
        rect(slide, x, 1.45, card_w - gap, 3.55, WHITE)
        rect(slide, x, 1.45, card_w - gap, 0.62, [BLUE, TEAL, ORANGE, NAVY, RGBColor(100, 120, 160)][i % 5])
        text_box(slide, x, 1.55, card_w - gap, 0.35, str(i + 1), 16, WHITE, True, PP_ALIGN.CENTER)
        text_box(slide, x + 0.18, 2.28, card_w - 0.55, 1.85, step, 14, TEXT, False, PP_ALIGN.LEFT)
    if tips:
        rect(slide, 0.75, 5.42, 11.75, 1.05, RGBColor(228, 238, 247))
        text_box(slide, 1.0, 5.65, 11.25, 0.55, "Presenter tips: " + " | ".join(tips), 14, NAVY, True)
    text_box(slide, 0.7, 7.05, 11.8, 0.22, "Jaziah Customs Brokerage", 8, GRAY)

def two_column_slide(prs, title, left_title, left_items, right_title, right_items):
    slide = prs.slides.add_slide(prs.slide_layouts[6])
    slide.background.fill.solid()
    slide.background.fill.fore_color.rgb = LIGHT
    rect(slide, 0, 0, 13.333, 0.12, ORANGE, False)
    text_box(slide, 0.7, 0.42, 11.8, 0.55, title, 24, NAVY, True)
    rect(slide, 0.75, 1.35, 5.75, 5.25, WHITE)
    rect(slide, 6.83, 1.35, 5.75, 5.25, WHITE)
    text_box(slide, 1.05, 1.65, 5.1, 0.45, left_title, 18, BLUE, True)
    text_box(slide, 7.13, 1.65, 5.1, 0.45, right_title, 18, TEAL, True)
    text_box(slide, 1.05, 2.25, 5.1, 3.85, "\n".join("• " + x for x in left_items), 15, TEXT)
    text_box(slide, 7.13, 2.25, 5.1, 3.85, "\n".join("• " + x for x in right_items), 15, TEXT)
    text_box(slide, 0.7, 7.05, 11.8, 0.22, "Jaziah Customs Brokerage", 8, GRAY)

LOGIN_STEPS = [
    "Open http://shipment-system.test/login",
    "Enter the role-assigned email",
    "Enter the current password",
    "Select Sign in",
    "Use the sidebar and logout afterward",
]

ADMIN = {
    "name": "Administrator",
    "email": "admin@jaziah.local",
    "processes": [
        ("Dashboard", ["Open Dashboard", "Review shipment and customs totals", "Review deadlines and financial KPIs", "Identify records needing action"]),
        ("Shipment & Customs Setup", ["Open Shipments", "Create or select a shipment", "Enter B/L and party details", "Open or create a customs entry", "Maintain stages and requirements"]),
        ("Containers & Documents", ["Open Containers", "Create or verify container numbers", "Link containers to customs entries", "Upload approved documents", "Review deadlines"]),
        ("Financial Control", ["Open budgets and batches", "Approve or return budgets", "Review disbursements and expenses", "Review liquidations and billing"]),
        ("Administration", ["Open Master Data", "Maintain approved master records", "Open Users", "Assign role and active status", "Review Audit Log"]),
    ],
}

OPERATIONS = {
    "name": "Operations",
    "email": "operations@jaziah.local",
    "processes": [
        ("Shipment Registration", ["Open Shipments", "Select Create", "Enter B/L and shipping details", "Add consignee, consignor and line", "Save and verify"]),
        ("Customs Entry", ["Open the shipment", "Create or select customs entry", "Enter entry number and dates", "Select port and selectivity", "Save"]),
        ("Container Management", ["Open Containers", "Search before creating", "Enter container number and size", "Link container to customs entry", "Review duplicate checks"]),
        ("Stage & Deadline Updates", ["Open Customs Entries", "Review current stage", "Update requirements and evidence", "Check storage, DO and detention dates", "Save changes"]),
        ("Documents & Reports", ["Open Documents", "Upload the correct document type", "Verify the saved file", "Open Reports", "Apply filters and export if needed"]),
    ],
}

CUSTOMS = {
    "name": "Customs / Releasing",
    "email": "customs@jaziah.local",
    "processes": [
        ("Customs Workflow", ["Open Customs Entries", "Select the active entry", "Update current stage", "Complete requirements", "Verify dates and personnel"]),
        ("Releasing Batch", ["Open Releasing Batches", "Create or select a batch", "Set batch date range", "Add customs entries", "Confirm the batch"]),
        ("Budget Creation", ["Open Budgets", "Create a budget for the entry", "Select or add approved charge lines", "Review calculated totals", "Save"]),
        ("Budget Submission", ["Review all lines", "Check quantities and rates", "Submit the budget", "Monitor approval status", "Correct only if returned"]),
        ("Reports & Import", ["Open Reports", "Filter by batch or date", "Review releasing totals", "Use Legacy Import for approved workbooks", "Review import preview before commit"]),
    ],
}

FINANCE = {
    "name": "Finance / Billing",
    "email": "finance@jaziah.local",
    "processes": [
        ("Budget Approval", ["Open Budgets", "Review submitted request", "Verify lines and totals", "Approve or return for correction", "Record approval result"]),
        ("Disbursement", ["Open the approved budget", "Enter disbursement amount", "Select method and bank", "Add reference number", "Release"]),
        ("Expenses", ["Open Expenses", "Create expense", "Select customs entry and charge", "Enter payee and receipt", "Save"]),
        ("Liquidation", ["Open Liquidations", "Review budget, disbursement and actuals", "Enter additional releasing or reimbursement", "Record cash return", "Complete liquidation"]),
        ("Deposits & Billing", ["Open Container Deposits", "Update paid/refund status", "Open Billings", "Create invoice", "Add lines and record payment"]),
    ],
}

VIEWER = {
    "name": "Viewer",
    "email": "viewer@jaziah.local",
    "processes": [
        ("Dashboard Review", ["Open Dashboard", "Review KPIs", "Identify operational alerts", "Open linked details"]),
        ("Shipment Review", ["Open Shipments", "Apply available filters", "Open a shipment", "Review B/L and party details"]),
        ("Customs & Container Review", ["Open Customs Entries", "Review stages and requirements", "Open Containers", "Review container links"]),
        ("Finance Review", ["Open Budgets", "Review status and totals", "Open Deposits or Billings", "Review payment information"]),
        ("Reports", ["Open Reports", "Select report type", "Apply filters", "Review or export permitted output"]),
    ],
}

IT = {
    "name": "IT",
    "email": "hr@jaziah.local",
    "processes": [
        ("System Sign-In", ["Open the login page", "Sign in with the IT account", "Open Dashboard", "Confirm assigned access"]),
        ("Security & Users", ["Review account status", "Coordinate role assignments", "Protect passwords", "Log out on shared systems"]),
        ("Data Protection", ["Maintain database backups", "Preserve pre-reset and export backups", "Test restore procedures", "Restrict backup access"]),
        ("Application Care", ["Keep Laravel dependencies current", "Review deployment readiness", "Verify scheduler and logs", "Escalate application failures"]),
    ],
}

roles = [ADMIN, OPERATIONS, CUSTOMS, FINANCE, VIEWER, IT]

def make_deck(role=None):
    prs = Presentation()
    prs.slide_width = Inches(13.333)
    prs.slide_height = Inches(7.5)
    if role is None:
        title_slide(prs, "Shipment Management System", "Process-by-process client presentation")
        section_slide(prs, "01", "System Overview", "A guided walkthrough for dashboard, shipment operations, customs releasing, finance and reporting.")
        content_slide(prs, "Presentation Guide", bullets=[
            "Purpose: demonstrate the normal workflow for each role",
            "Scope: Admin, Operations, Customs/Releasing, Finance/Billing and Viewer",
            "Best practice: enter only verified and approved information",
            "Security: change passwords after the first login",
            "Presentation URL: http://shipment-system.test",
        ])
        content_slide(prs, "Role Access", cards=[
            {"label": "Administrator", "text": "Full system access, master data and user administration", "color": BLUE},
            {"label": "Operations", "text": "Shipments, customs, containers, documents and imports", "color": TEAL},
            {"label": "Customs/Releasing", "text": "Customs stages, batches, budgets and reports", "color": ORANGE},
            {"label": "Finance/Billing", "text": "Approval, disbursements, expenses, liquidation and billing", "color": NAVY},
            {"label": "Viewer", "text": "Read-only operational and financial review", "color": RGBColor(100, 120, 160)},
        ])
    else:
        title_slide(prs, role["name"] + " User Presentation", "Account: " + role["email"])

    process_slide(prs, "Getting Started", LOGIN_STEPS,
                  ["Use the assigned account", "Confirm the correct role", "Sign out after demonstration"])

    selected = [role] if role else roles
    for r in selected:
        section_slide(prs, "A", r["name"] + " Role", "Account: " + r["email"] + " | Password: Jaziah12345!!")
        for i, (process_name, steps) in enumerate(r["processes"], 1):
            process_slide(prs, r["name"] + " - " + process_name, steps,
                          ["Demonstrate with clean sample data", "Confirm the result before moving to the next step"])

    two_column_slide(prs, "Controls & Best Practices",
                     "Do", [
                         "Verify B/L and entry numbers",
                         "Use approved master data",
                         "Save only complete records",
                         "Review reports and audit trail",
                         "Logout from shared computers",
                     ],
                     "Avoid", [
                         "Duplicate container numbers",
                         "Unverified financial entries",
                         "Sharing passwords",
                         "Skipping required evidence",
                         "Deleting records needed for audit",
                     ])
    title_slide(prs, "Questions & Demonstration", "Thank you")
    return prs

combined = make_deck()
combined.save(OUT / "JAZIAH_COMPLETE_CLIENT_PRESENTATION.pptx")

for role in roles:
    deck = make_deck(role)
    filename = role["name"].upper().replace(" ", "_").replace("/", "_") + "_PRESENTATION.pptx"
    deck.save(OUT / filename)

print("Created in", OUT)
