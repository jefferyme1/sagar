# UX/UI Design System — AARJAY GDP Portal

**Branch intent:** `ux/audit-and-design-system` (specification).  
**Implementation:** `ux/foundation-components` applies tokens/partials; pilots consume them.

## 1. Principles

1. One commercial product — shared components, not per-module invention.
2. Hierarchy over decoration — risk and next action outrank vanity metrics.
3. Work sequence over database column order.
4. One H1 and one obvious primary action per page state.
5. Meaning not colour alone (icons/text + semantic colour).
6. Preserve GDP evidence; reorder / conditionally reveal / explain — do not delete.

## 2. Layout

| Token / rule | Value |
|--------------|-------|
| `--sidebar-width` | 260px (existing) |
| `--topbar-height` | 64px (existing) |
| Content max width | `var(--content-max-width, 1200px)` |
| Content padding | 24px–28px desktop; 16px mobile |
| Spacing scale | `--space-1` 4px … `--space-8` 48px (8 / 16 / 24 / 32 / 48 primary steps) |
| Grid | Bootstrap 12-column |

## 3. Typography

| Role | Size / weight |
|------|----------------|
| Page title (H1) | 1.5rem / 700 |
| Section (H2) | 1.05rem / 600 |
| Body | 0.9375rem / 400 |
| Helper | 0.8125rem / 400 |
| **Minimum label** | **0.75rem** — never smaller |

Font: existing `--font-family` (Inter). One H1 per page. Prefer `.page-header-title` / `.page-header-subtitle`.

## 4. Colour semantics

| Token meaning | Use |
|---------------|-----|
| Danger | Stop, overdue, OOR, recall-class risk |
| Warning | Due soon, needs review |
| Success | Complete, healthy |
| Info | Guidance only |
| Neutral | Non-actionable counts |

Do not invent pastel decorative cards. Do not use colour as the only status cue.

## 5. Buttons

| Role | Class mapping |
|------|----------------|
| Primary | `.btn.btn-primary` — **one** filled primary per page state |
| Secondary | `.btn.btn-outline-primary` or `.btn-outline-secondary` |
| Tertiary | text / link button |
| Destructive | `.btn-outline-danger` — separated from primary cluster |
| Semantic helpers | `.btn-action-primary`, `.btn-action-secondary`, `.btn-action-danger` (foundation) |

Avoid competing `.btn-success` as a second primary (e.g. “Add line” → secondary).

## 6. Forms

- Control height: 40px default; 36px compact only in tables.
- Mandatory: red asterisk + `required` where HTML validation is used; group Required vs collapsed Advanced.
- Errors: field `is-invalid` + concise page summary; associate labels with `for`/`id`.
- Advanced / GDP-extra fields: collapsed until needed or method-conditional.

## 7. Components (named)

| Component | Purpose | Partial / class |
|-----------|---------|-----------------|
| PageHeader | Title, one sentence, primary actions | `partials/ui_page_header.php`, `.page-header` |
| AttentionCard | Max 4 urgent actionable cards | `.attention-card`, `partials/ui_attention_card.php` |
| MetricChip | Compact secondary metrics | `.metric-chip` |
| FilterBar | Consistent list filters | `.filter-bar` (enforce) |
| StatusBadge | Semantic status only | `.status-badge`, `.status-badge--*` |
| AlertPanel | Guidance / warning | Bootstrap `alert` + `.alert-panel` |
| EmptyState | Next action explained | `.empty-state` (existing + enforce) |
| WorkflowSteps | Guided create flows | `.workflow-steps` |
| ConfirmModal | Prefer `#confirmModal` over native confirm | layout footer |
| LoadingSkeleton | `.skeleton` | existing |
| Line row expand | Summary + detail for pricing | `.line-row-summary` / `.line-row-detail` |

## 8. Tables

- Decision columns first.
- Secondary / pricing columns in expandable row detail below 1280px.
- **Never** force page-level horizontal scroll via `min-width:1560px`.
- Prefer `table-responsive` only for true overflow of secondary detail.

## 9. Status badges

Canonical classes (foundation):

- `.status-badge--draft|pending|approved|rejected|active|inactive|overdue|paid|void`

Map module statuses to these; stop inventing per-page `$badge` hex maps for new work.

## 10. Dashboard IA (Stage 3)

1. Page introduction (title + role sentence)  
2. Immediate attention ≤4 cards (risk + actionability; filtered links)  
3. My work (tasks, approvals, training, notifications)  
4. Operational summary (compact; no duplicates)  
5. Quick actions (permission-filtered; ≤5; one primary)

## 11. Sales Order IA (Stage 4)

1. Customer and order (+ qualification panel)  
2. Products and quantities (central workspace)  
3. Stock and fulfilment  
4. Delivery and transport (conditional)  
5. Review and submit (one primary by status/permission)

Field `name=` attributes and server validation remain unchanged unless separately approved.

## 12. Accessibility & responsive matrix

| Viewport | Requirement |
|----------|-------------|
| 1440 | Full hierarchy |
| 1280×800 | ≤4 attention cards; no SO page horizontal scroll |
| 1024 | Priority columns + expand |
| 768 | Single column; ≥44px touch |
| 390 | Vertical stepper; card lines |

Target WCAG 2.2 AA where reasonably applicable: focus-visible, labelled controls, contrast, not colour-only meaning.

## 13. Anti-patterns (rejected)

- Recolour-only / shadow / radius cosmetics without hierarchy change  
- One-off page CSS for every module  
- Unexplained abbreviations (List £, OOR without expansion)  
- Borders around every subsection  
- Multiple competing primary buttons  
- Removing GDP evidence fields to shorten a page  
