# UX/UI Implementation Plan

## Branch sequence

| Order | Branch | Contents |
|------:|--------|----------|
| 1 | `ux/audit-and-design-system` | This docs folder only |
| 2 | `ux/foundation-components` | Tokens, CSS components, shared partials |
| 3 | `ux/pilot-dashboard` | Dashboard Stage 3 |
| 4 | `ux/pilot-sales-order` | Sales Order create/edit Stage 4 |

Then refine DS from pilot learnings; roll out by module family (Trade → Partners/Products → People → GDP → Accounts → Admin).

## Per-branch rules

- Reviewable focused diff  
- Before/after notes or screenshots in PR/description  
- Viewport checks per design system matrix  
- No unrelated logic / schema / RBAC / stock / VAT changes  
- Existing functional and RBAC tests must pass  
- Independent Reviewer approval before merge to main  
- **No live deploy** until owner authorises  

## Pilot file targets

### Dashboard
- `app/Views/dashboard/index.php`
- `app/Controllers/DashboardController.php` (data shaping for priority only)
- `assets/css/pharma.css`
- `app/Views/partials/ui_*.php` as needed

### Sales Order
- `app/Views/sales_orders/add.php`, `edit.php`
- `app/Views/partials/sales_order_lines.php`
- `assets/js/pharma.js` (layout/keyboard only)
- Shared foundation CSS/partials

## Reviewer checklist (pilots)

- [ ] Hierarchy matches wireframes  
- [ ] No duplicate KPIs (dashboard)  
- [ ] SO step order: customer → products → fulfilment → transport → review  
- [ ] No page-level horizontal scroll at 1280px  
- [ ] One primary action per state  
- [ ] Labels / focus / contrast smoke  
- [ ] RBAC and calculation regression tests green  
