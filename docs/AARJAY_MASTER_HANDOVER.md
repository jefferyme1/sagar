# AARJAY Master Handover

**Audience:** business owner and any engineer / Cursor agent resuming work on a new device  
**Product:** AARJAY GDP Commercial Pilot Portal (`1.0.0-pilot`)  
**Authority for day-to-day resume:** `AGENTS.md` (always read first)  
**Living status:** `docs/CURRENT_PROJECT_STATUS.md`

---

## What this system is

A single-tenant PHP/MySQL MVC portal for GDP-oriented wholesale operations and QMS **support**. It helps run controlled processes; it does **not** certify MHRA approval or automatic GDP compliance.

Identity and schema floor: `VERSION.txt` (schema floor **287**).

---

## How work is governed

1. Read `AGENTS.md` and the required reading order.  
2. **Manager** plans; **Analyst** inspects; **Builder** implements approved scope on a feature branch; **Reviewer** checks independently.  
3. No direct edits on `main`. No agent access to cPanel / production.  
4. Merge, push, and deploy need **separate** owner permission.  
5. Credentials stay off Git (`app/config.php`, `.env`, DB passwords, hosting secrets).

Cursor rules under `.cursor/rules/` reinforce governance, workflow, and GDP protection without replacing the long specs.

---

## Architecture snapshot

- App root = this repository root  
- MVC under `app/`; migrations under `migrations/`  
- Evidence in `storage/private/`  
- Soft void / workflows / e-sign / TradeGate / Evidence ACL as implemented in services  

Details: `MASTER_SPEC.md`, `PORTAL_TECHNICAL_INVENTORY.md`, `docs/ENGINEERING_STANDARD.md`.

---

## Where we are (summary)

Recorded accurately in `docs/CURRENT_PROJECT_STATUS.md`. In short:

- Repository tip referenced for continuity baseline: **`2d048ee`** on branch **`main`** (update status doc when that tip moves).  
- Security **Foundation** repairs completed (permissions, void vs delete, export/lookup/file access, navigation/catalogue, search path fixes).  
- Staging path: **`/new_release_2026_07_30`** — holds Foundation repairs and UX pilot.  
- Search / Global Search and Permissions warning fixes verified on staging.  
- Dashboard and Sales Order UX pilot deployed to staging; **owner rejected visual quality** — do **not** roll the current UX pilot visual form to more modules.  
- Next design task: high-fidelity prototypes for Dashboard, CAPA list, Sales Order, and a standard record-detail page.

Deferred / blocked work is listed in `docs/CURRENT_PROJECT_STATUS.md` and must **not** be described as completed.

---

## Cross-device continuity

| Travels when committed and pushed | Does not travel automatically |
|-----------------------------------|-------------------------------|
| Code, docs, agents, rules, `AGENTS.md` | Local Cursor chat history |
| Remote branches | Uncommitted local files |
| | Private config and credentials on each machine |

Use **repository-relative** paths. Do not rely on absolute machine paths from older Mac downloads.

---

## Related documents

| Document | Role |
|----------|------|
| `AGENTS.md` | Permanent resume entrypoint |
| `docs/CURRENT_PROJECT_STATUS.md` | Done / staging / next / deferred |
| `docs/DECISION_LOG.md` | Durable decisions |
| `docs/DEPLOYMENT_AND_ROLLBACK.md` | Deploy / rollback orientation |
| `docs/UX_REDESIGN_BRIEF.md` | UX direction after pilot rejection |
| `SESSION_HANDOFF.md` | Historical snapshot only (2026-07-18) |
| `MASTER_SPEC.md` | Spec non-negotiables |
| `docs/ENGINEERING_STANDARD.md` | Engineering minimums |
