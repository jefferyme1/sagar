# Decision log

Durable product and process decisions. Newest first.  
Day-to-day resume: `AGENTS.md`. Status: `docs/CURRENT_PROJECT_STATUS.md`.

---

## 2026-08-02 — Cross-device continuity package

- **`AGENTS.md`** is the permanent “how to resume” entrypoint for every Cursor session.  
- **`SESSION_HANDOFF.md`** remains a dated historical snapshot only — not the live source of truth.  
- Cursor rules reconstructed as concise `.mdc` files under `.cursor/rules/` (governance, safe workflow, GDP protection). Do not search old devices for prior rule filenames.  
- Continuity docs live under `docs/` (`AARJAY_MASTER_HANDOVER`, `CURRENT_PROJECT_STATUS`, this log, deployment/rollback, UX brief).  
- Machine-specific absolute paths should be removed from operational docs in favour of repository-relative paths.
- **`MANIFEST.sha256`:** obsolete hashes for missing `.cursor/rules/{master-spec,portal-context,module-redesign-notes}.mdc` were removed. A **full** `scripts/make_manifest.sh` refresh (including new continuity files) is deferred to the next intentional release packaging — do not treat a partial continuity edit as a signed release.

---

## 2026-07 / 2026-08 — UX pilot visual quality rejected

- Dashboard and Sales Order UX pilot were deployed to staging (`/new_release_2026_07_30`).  
- Owner rejected current visual quality.  
- **Decision:** do not roll the current UX pilot visual form to more modules.  
- **Next:** high-fidelity prototypes for Dashboard, CAPA list, Sales Order, and a standard record-detail page before further UX implementation rollout.

---

## Commercial Pilot identity

- Release line `1.0.0-pilot` / `controlled_validation_candidate`.  
- Schema floor **287**.  
- Product is a GDP-oriented support system; never claim MHRA approval or automatic GDP compliance.  
- Single-tenant install model (one customer organisation per deployment).

---

## Engineering / GDP (standing)

- Soft void for GDP/finance-critical records; no hard delete.  
- Sites remain configurable (`site_profiles`); never hard-code as the only sites.  
- No secrets in Git; local `app/config.php` / `.env` per device.  
- Feature work on branches; Reviewer after Builder; owner-controlled push/deploy.  
- See `MASTER_SPEC.md` non-negotiables and `docs/ENGINEERING_STANDARD.md`.
