# UX/UI Stage 1 — Current-State Audit

**Programme:** AARJAY Portal UX/UI Professionalisation  
**Scope:** Read-only findings captured for implementation.  
**Baseline commit at docs branch:** see git history for `ux/audit-and-design-system`.

## Scores (out of 10)

| Dimension | Score |
|-----------|------:|
| Functional capability | 8 |
| Visual hierarchy | 3 |
| Cognitive load | 3 |
| Workflow fit (Sales Order) | 3 |
| Component uniformity | 4 |
| Terminology clarity | 4 |
| Responsiveness | 3 |
| Accessibility | 4 |
| First-time-user comprehension | 3 |
| **Overall product UX** | **3.5** |

## Page inventory (representative)

| Type | Routes / examples | Top issue | Severity |
|------|-------------------|-----------|----------|
| Dashboard | `/`, `/dashboard` | KPI duplication; equal prominence | Critical |
| List/index | `/sales-order`, `/supplier`, `/deviation` | Uneven filters; too many columns | Major |
| Detail | `/sales-order/{id}` | Many competing primary actions | Major |
| Create/edit | `/sales-order/create` | Wrong step order; dense lines | Critical |
| Approval/status | Confirm / advance on view | Unclear next step | Major |
| Tables | portal-wide | Forced wide min-width | Critical |
| Search/filters | `.filter-bar` uneven | Inconsistent pattern | Major |
| Modals | `#confirmModal` vs `prompt`/`confirm` | Split confirm UX | Major |
| Notifications | flash per view | Not centralized | Moderate |
| Empty states | mixed | Often no next action | Moderate |
| Validation | `is-invalid` + summary | Incomplete label association | Moderate |
| Mobile/tablet | Bootstrap cols | Long KPI stacks; table overflow | Major |
| Nav / headers | `header.php` + page `h1` | Dual breadcrumbs; inverted hierarchy | Major |

## Dashboard — exact problems

**Files:** `app/Views/dashboard/index.php`, `app/Controllers/DashboardController.php`

### Critical
- Role “Start here” / priority queue stacked on four KPI rows that repeat the same urgency metrics.
- Vanity metrics (e.g. hardcoded Report Types) compete visually with GDP-critical counts.
- ≈10–12 primary-looking cards above the fold before actionable lists.

### Major
- Quick actions duplicated in page header and Quick Actions panel.
- Licences Expiring / Overdue Supplier CAPAs often non-linked or disabled.
- Colour/emoji as primary urgency signal; inline hex borders.
- Broken legacy “New PO” CTA (create redirects as read-only).
- QMS open cards link to unfiltered indexes.

### Moderate / Minor
- Multiple local badge maps; tiny table fonts; long scroll at 1280×800.

## New Sales Order — exact problems

**Files:** `app/Views/sales_orders/add.php`, `app/Views/partials/sales_order_lines.php`

### Critical
- Section order: Customer → **Transport** → Order Lines (wrong work sequence).
- Lines table `min-width:1560px` with abbreviated List/Sell/Cost/Rebate/Margin headers.
- No guided steps or review gate.

### Major
- Status / payment fields compete early; no qualification panel after customer.
- Fulfilment scattered (Stock Reserved + batch in dense grid).
- Transport always visible (not method-conditional).
- One “Save Sales Order” primary; long GDP paragraphs compete with entry.

### Moderate
- Breadcrumb `/\` risk; competing green “Add product line”; totals inside scrolled table.

## Portal-wide inconsistencies

| Finding | Severity |
|---------|----------|
| Bootstrap + tokens + ~1191 inline `style=` attrs | Critical |
| Many primary-looking buttons on one screen | Critical |
| Dual badge systems (design tokens unused) | Major |
| Confirm: `#confirmModal` vs native `prompt`/`confirm` | Major |
| Flash not in layout (each view must call `flash()`) | Major |
| No spacing/type scale tokens; dead CSS classes | Moderate |

## Shared foundations to reuse

- `assets/css/pharma.css` tokens and shells (`.page-header`, `.form-card`, `.table-card`, `.stat-card`)
- `app/Views/layout/header.php` / `footer.php`
- Partials: `lookup_picker.php`, `product_picker_cell.php`, `sales_order_lines.php`, `trade_override_fields.php`

## Logic protection (non-negotiable)

This programme must **not** silently change RBAC, RP authority, status transitions, VAT, stock quantities, batch allocation, GRN/Dispatch, invoice balances, SoftLifecycle, audit logs, e-signatures, schema, or routes. UI reorders and conditional reveal only unless separately approved.
