# AARJAY GDP Portal — Start here

**New Cursor / agent sessions:** read **`AGENTS.md` first**, then `docs/CURRENT_PROJECT_STATUS.md`.

## Run locally (repository root)

This repository root **is** the application root (no nested `mvc/` folder).

```bash
# From the repository root
./start-portal.sh
```

On Windows (Git Bash or WSL), use the same script from the repo root. If shell scripts are unavailable, start the PHP built-in server from the repository root the same way `start-portal.sh` does (`php -S 127.0.0.1:8080 dev-router.php` — confirm against `start-portal.sh` on your clone).

Open **http://127.0.0.1:8080**

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@pharma.com` | `Admin@1234` |
| RP | `rp@pharma.com` | `Staff@1234` |
| Manager | `sarah@pharma.com` | `Staff@1234` |
| Staff | `james@pharma.com` | `Staff@1234` |

Change password on first login. Full details: `RUN_ME.md`.

**Demo credentials are for local/demo only.** Never commit real production passwords.

**Use this path:** Purchase Request → Goods Receiving → Stock · Sales Order → Dispatch · Temperature Excursions under Premises.

**Do not use** legacy PO / Delivery / Invoice / Contract for new work (read-only archive).

## Cross-device

Committed and pushed files travel with git. Each device needs its own private `app/config.php` / database. Ordinary Cursor chat history may not travel. See `AGENTS.md`.
