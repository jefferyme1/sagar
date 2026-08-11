# AGENTS.md — Cross-device entrypoint (read this first)

**Every new Cursor session must start here.** This file is the permanent “how to resume” guide for the AARJAY GDP Portal. Dated handoff notes such as `SESSION_HANDOFF.md` are historical snapshots only — they are not the source of truth for current status.

---

## Repository purpose

This repository is the **AARJAY GDP Commercial Pilot Portal**: a single-tenant PHP/MySQL MVC system for GDP-oriented wholesale operations and QMS support (AARJAY Healthcare Ltd and similar wholesalers).

- Product identity: sellable GDP-oriented ops + QMS **support** system  
- **Not** MHRA-approved; does **not** certify GDP compliance  
- Release line: see `VERSION.txt` (currently `1.0.0-pilot`, schema floor **287**)  
- This git clone **is** the application root (there is no nested `mvc/` folder in this repository)

---

## Current architecture (brief)

| Layer | Location |
|-------|----------|
| Entry / router | `index.php`, `dev-router.php`, `app/routes.php` |
| Controllers / Models / Views | `app/Controllers/`, `app/Models/`, `app/Views/` |
| Domain services | `app/Services/` (SoftLifecycle, Esign, TradeGate, Evidence, …) |
| Auth / uploads / helpers | `app/Helpers/` |
| Migrations | `migrations/` (forward-only; floor **287+**) |
| Private evidence | `storage/private/` (not web-served) |
| Local config (per device) | `app/config.php` — **gitignored**; never commit |
| Cursor agents | `.cursor/agents/` |
| Cursor rules | `.cursor/rules/` |

Sites (e.g. Woodhall, Grovehill) must remain **configurable** via `site_profiles` — never hard-code them as the only sites.

---

## Required document reading order

1. **`AGENTS.md`** (this file) — resume contract, roles, workflow  
2. **`VERSION.txt`** — release identity and schema floor  
3. **`docs/CURRENT_PROJECT_STATUS.md`** — what is done, staging state, next work  
4. **`docs/AARJAY_MASTER_HANDOVER.md`** — owner-facing continuity / handover  
5. **`MASTER_SPEC.md`** — authoritative functional / GDP non-negotiables  
6. **`docs/ENGINEERING_STANDARD.md`** — coding / migration / release minimums  
7. **`docs/DECISION_LOG.md`** — durable decisions  
8. **`docs/DEPLOYMENT_AND_ROLLBACK.md`** — staging / rollback orientation (no cPanel from agents)  
9. **`docs/UX_REDESIGN_BRIEF.md`** — UX pilot status and next design task  
10. Role file for the agent you are acting as (see below)

Then open module-specific docs only as needed (`docs/ux/*`, `KNOWN_LIMITATIONS.md`, runbooks).

**Do not** treat `SESSION_HANDOFF.md` as current status. It is a dated historical snapshot from the 2026-07-18 programme.

---

## Four portal roles

| Role | File | Duty |
|------|------|------|
| **Manager** | `.cursor/agents/portal-manager.md` | Plans and coordinates. Read-only. Never implements. |
| **Analyst** | `.cursor/agents/portal-analyst.md` | Inspects one page/workflow. Read-only. Explains how it works now. |
| **Builder** | `.cursor/agents/portal-builder.md` | Changes **only** approved scope on a **feature branch**. |
| **Reviewer** | `.cursor/agents/portal-reviewer.md` | Independently checks completed Builder work. Read-only. |

**Workflow:** Manager plans → user approves → Builder implements on a feature branch → Reviewer reviews → owner merges/pushes when separately authorised.

---

## Non-negotiable operating rules

1. **No direct production work** — never access cPanel, live hosting, or production data from agent sessions.  
2. **No credentials in Git** — never commit `.env`, `app/config.php`, database passwords, API keys, or cPanel details.  
3. **No unapproved changes to `main`** — never edit or commit directly on `main`. Use a feature branch.  
4. **Branch → test → review → merge → owner-push** — merge, push, and deploy each need **separate** explicit owner permission.  
5. **GDP / finance records** — soft void (reason + audit); no hard delete of regulated or finance-critical records.  
6. **Preserve working logic** — inspect before rebuild; server-side permissions; no “MHRA approved / automatically GDP compliant” claims.

Cursor project rules (always-on summaries):

- `.cursor/rules/01-project-governance.mdc`  
- `.cursor/rules/02-safe-development-workflow.mdc`  
- `.cursor/rules/03-gdp-logic-protection.mdc`  

Full detail lives in `MASTER_SPEC.md` and engineering docs — rules stay short on purpose.

---

## How a new computer resumes this project

1. Clone this repository (or `git pull` on an existing clone).  
2. Open the **repository root** in Cursor (this folder is the app root).  
3. Read **`AGENTS.md`**, then follow the reading order above.  
4. Confirm **branch**, **commit**, and **`docs/CURRENT_PROJECT_STATUS.md`** before planning or coding.  
5. Create local private config from examples (see `RUN_ME.md` / `START_HERE.md`) — each device keeps its own `app/config.php` / DB / `.env`.  
6. Start the local stack with repo-relative scripts (`./start-portal.sh` or the Windows-equivalent documented in `RUN_ME.md`).  
7. Use Manager / Analyst / Builder / Reviewer as above; never skip Reviewer for material changes.

### What travels across devices vs what does not

| Travels (if committed **and** pushed) | Does **not** travel automatically |
|----------------------------------------|-----------------------------------|
| Source code, migrations, docs, `.cursor/agents/`, `.cursor/rules/`, `AGENTS.md` | Ordinary local Cursor **chat history** |
| Approved commits on remote branches | **Uncommitted** local files |
| Shared demo docs (e.g. `RUN_ME.md`) | Private config: `.env`, `app/config.php`, DB passwords, cPanel details |
| | Personal Cursor user skills / IDE settings outside the repo |

**Each device must maintain its own private configuration.** Credentials must never be committed.

---

## Quick pointers

- Local run / demo logins: `START_HERE.md`, `RUN_ME.md` (demo passwords are for local/demo only; change on first login).  
- Staging context (path only; no agent production access): see `docs/CURRENT_PROJECT_STATUS.md` and `docs/DEPLOYMENT_AND_ROLLBACK.md`.  
- Historical floor-282 programme snapshot: `SESSION_HANDOFF.md` (obsolete as live status).  

---

## Session start checklist (paste for new sessions)

> Read `AGENTS.md` and follow its required document reading order. Confirm the branch, commit and current project status in `docs/CURRENT_PROJECT_STATUS.md` before any planning or implementation.
