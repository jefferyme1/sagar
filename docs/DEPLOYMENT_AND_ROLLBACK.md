# Deployment and rollback (orientation)

**Audience:** owner / authorised operator  
**Agents:** read for context only. **Never** access cPanel, live hosting, or production data. Never push or deploy without separate explicit owner permission.

Canonical hosted detail: `docs/HOSTED_DEPLOYMENT_SPEC.md`. Also see `CPANEL_DEPLOYMENT.md`, `GO_LIVE_RUNBOOK.md`, `RELEASE_CHECKLIST.md` where present.

---

## Environments (conceptual)

| Environment | Notes |
|-------------|--------|
| Local clone | Per-device `app/config.php`, local DB; start via `start-portal.sh` / docs in `RUN_ME.md` |
| Staging | Path recorded in status: `/new_release_2026_07_30` — Foundation + UX pilot. Owner-operated. |
| Production | Owner-operated only. Agents have no production access. |

Confirm current staging/production state in `docs/CURRENT_PROJECT_STATUS.md` before any release discussion.

---

## Safe release pattern

1. Feature branch from up-to-date `main`.  
2. Implement approved scope only; local tests.  
3. Reviewer pass.  
4. Owner merge to `main` when ready.  
5. Owner push to remote when ready.  
6. Owner deploys to staging first; verify.  
7. Production only after explicit owner decision and checklist.

Never commit credentials. Verify `VERSION.txt` / migration floor (**287+**) and run smoke/regression scripts appropriate to the change (`scripts/regression_smoke_test.sh`, module tests under `scripts/tests/`).

---

## Staging notes (as of status doc)

- Staging contains Foundation security repairs and the UX pilot.  
- Search / Global Search and Permissions warning fixes were verified there.  
- UX pilot visual form was **rejected** for wider rollout — do not expand that visual style to more modules until new prototypes are approved (`docs/UX_REDESIGN_BRIEF.md`).

---

## Rollback orientation

| Change type | Typical rollback |
|-------------|------------------|
| Docs / Cursor rules only | Revert commit or restore files from git |
| App code on staging | Redeploy previous known-good package; keep DB/evidence consistent with that package |
| Forward migrations | Prefer forward fix; DB-only restore is insufficient without private evidence files (`VERSION.txt` / prove_restore guidance) |
| Evidence / uploads | Restore evidence backup with DB when proving restore (`scripts/prove_restore.sh`, `EVIDENCE_CHECK`) |

Exact hosting steps are owner-run. Agents must not execute production rollback commands.

---

## Cross-device reminder

Deployed artefacts and git history travel only if committed and pushed. Each device keeps private config. Uncommitted work and local chat history do not travel with the repo.
