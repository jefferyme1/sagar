# Session handoff — HISTORICAL SNAPSHOT ONLY

> **Not the live source of truth.** For current resume instructions use **`AGENTS.md`**, then **`docs/CURRENT_PROJECT_STATUS.md`**.  
> This file is retained as a **dated snapshot** of the 2026-07-18 redesign programme (floor **282**). Schema floor for Commercial Pilot is now **287** (`VERSION.txt`).

**Date of snapshot:** 2026-07-18  
**System:** AARJAY GDP Portal (repository root — this clone is the app root)  
**Portal (local):** http://127.0.0.1:8080/login  
**Demo logins:** see `RUN_ME.md` / `START_HERE.md` (local/demo only; change on first login)

---

## Status (as of 2026-07-18 — obsolete as live status)

**GDP settlement COMPLETE (floor was 244).**  
**Product redesign programme 245–282 SHIPPED.**

Floor at snapshot = **282** (superseded by Commercial Pilot floor **287**).

---

## Programme shipped (245–282)

| Keys | Work |
|------|------|
| **245** | Universal Back + Home; product filter uniformity; Analytics KPI redesign |
| **250–255** | Company type wizard; company hub; site↔company; contractor All/Include/Exclude; company+site documents |
| **256–265** | TA bidirectional + multi-site + attachments; SOP obsolete/acknowledge/change pack/attachments; Comm reasons + mailto/WhatsApp |
| **266–270** | Forms ops templates (CN/box/ambient/fridge/…); Issue blank copy; 8 GDP reports |
| **271–278** | Expanded roles; user permission matrix; RP Portal; Inspector Portal (time-boxed) |
| **279–282** | Customer/Supplier verification pack (print + signed upload + approve) |

### Earlier bugfixes (same day)
- My Tasks → CAPA view (`mi.site` → site_profiles)
- Temperature Mapping new (`equipment_assets.site` → join)
- WDA Back → `/company-sites`
- Analytics counts as integers / money as £

### Still external / optional polish (at snapshot time)
- Cold-chain **live API** (vendor blocked; CSV works)
- Chart.js polish on Analytics (CSS bars shipped)
- Deeper UAT of every new screen

Prefer LARGE CHUNKS on further NEXT. *(Historical note — follow `docs/CURRENT_PROJECT_STATUS.md` for actual next work.)*
