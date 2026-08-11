# Current project status

**Last updated:** 2026-08-09  
**Resume via:** `AGENTS.md` (not `SESSION_HANDOFF.md`)  
**Release:** see `VERSION.txt` (`1.0.0-pilot`, schema floor **287**)

---

## Baseline reference

| Item | Value |
|------|-------|
| Branch (active feature) | `feature/pack-scan-bulk-import` |
| Branch (baseline) | `main` |
| Notes | Pack scan (GS1) + live Product/Batch Data Import in progress on feature branch. Continuity package may live on `docs/cross-device-continuity` until merged. |

---

## Completed — Security Foundation

The following Foundation work is **completed**:

- Void/Delete permission separation  
- Admin not automatically treated as RP  
- Export permission checks  
- Lookup access checks  
- Exact-path file access  
- Navigation and permission catalogue repairs  
- Search base-path duplication fix  
- Missing `can_*` permission-key warning fix  

---

## Staging

| Item | Status |
|------|--------|
| Staging URL path | `/new_release_2026_07_30` |
| Contents | Foundation repairs and UX pilot |
| Search / Global Search | Tested successfully on staging |
| Permissions warning | Fixed and verified on staging |
| Dashboard UX pilot | Deployed to staging |
| Sales Order UX pilot | Deployed to staging |

Agents must **not** access staging/production hosting or cPanel. Owner operates staging; agents use docs and local clones only.

---

## UX pilot decision

- Owner **rejected** the current UX pilot’s **visual quality**.  
- The UX pilot **must not** be rolled out to more modules in its current visual form.  
- **Next design task** (high-fidelity prototypes — design first, not portal-wide rollout):  
  - Dashboard  
  - CAPA list  
  - Sales Order  
  - Standard record-detail page  

See `docs/UX_REDESIGN_BRIEF.md`.

---

## Completed (feature branch) — Pack scan + bulk import (`feature/pack-scan-bulk-import`)

- New Batch: USB/paste GS1 Data Matrix scan → fill product (by barcode/GTIN), batch number, expiry (`Gs1Parser`, `/lookup/gs1-pack`).
- Scan match card shows manufacturer, strength, form/pack, batch, expiry (ScriptCheck-style ops fill).
- dm+d → Product CSV: `scripts/dmd_to_portal_csv.php` + `docs/DMD_PRODUCT_IMPORT.md` (TRUD download → Data Imports).
- Data Import: Products + Batch/Stock advance to **Imported** writes live rows (SKU/barcode/site_code validation; stock via receipt ledger; RBAC + atomic commit).
- Reviewer: **APPROVE WITH NOTES** (after majors fixed).
- Desktop overlay: `~/Desktop/pack_scan_bulk_import.zip` (owner cPanel upload).
- Not merged to `main` until owner authorises.

---

## Deferred and blocked (not completed)

Record separately. **Do not** describe these as done:

- Stock saleability and quarantine  
- Dispatch stock restoration  
- GRN / Trade Cycle compensation  
- Invoice / payment allocation reversal  
- Account Statement consistency  
- Dual CAPA systems  
- Party Contacts Void governance  
- Remaining export gaps  
- Remaining portal-wide UX rollout  
- Browser/webcam Data Matrix decode  
- FMD/NMVS pack verification  

---

## Historical note

`SESSION_HANDOFF.md` (2026-07-18, floor 282 programme) is a **dated snapshot** of an earlier redesign wave. Prefer this file and `VERSION.txt` for current floor and status.
