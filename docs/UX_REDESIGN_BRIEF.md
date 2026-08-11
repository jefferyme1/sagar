# UX redesign brief

**Status:** UX pilot visual quality **rejected** by owner — do not expand current pilot look to more modules.  
**Resume:** `AGENTS.md` → `docs/CURRENT_PROJECT_STATUS.md` → this brief.  
**Prior UX docs:** `docs/ux/README.md`, `docs/ux/01_STAGE1_AUDIT.md`, `docs/ux/02_DESIGN_SYSTEM.md`, `docs/ux/03_IMPLEMENTATION_PLAN.md`.

---

## What happened

- Foundation components and UX pilot work reached staging under `/new_release_2026_07_30`.  
- **Dashboard** and **Sales Order** UX pilot screens were deployed to staging.  
- Owner rejected the **visual quality** of the current pilot.  
- **Decision:** the current UX pilot visual form must **not** be rolled out to additional modules.

Portal-wide UX rollout remains **deferred** (see deferred list in `docs/CURRENT_PROJECT_STATUS.md`).

---

## Next design task (before more implementation)

Produce **high-fidelity prototypes** (design artefacts first) for:

1. **Dashboard**  
2. **CAPA list**  
3. **Sales Order**  
4. **Standard record-detail page** (reusable pattern for regulated record views)

Do not treat prototype approval as automatic permission to implement across the portal. Implementation still follows Manager → approval → Builder (feature branch) → Reviewer → owner push/deploy.

---

## Design constraints (standing)

- Preserve GDP workflows, permissions, audit, and e-sign behaviour while redesigning chrome/layout.  
- Prefer the established design-system direction in `docs/ux/02_DESIGN_SYSTEM.md`, but **visual execution must meet owner quality bar** — the rejected pilot proves that shipping incomplete visual polish is not acceptable.  
- Mobile usability matters; Reviewer checklist includes mobile layout.  
- Sites and branding remain configurable (organisation / site profiles) — do not hard-code site names into UI chrome.

---

## Out of scope for this brief

- Implementing portal-wide UX rollout  
- Changing regulated stock/finance logic under the guise of “UI polish”  
- Agent access to staging hosting to “tweak live CSS”
