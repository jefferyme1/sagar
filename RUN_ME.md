# AARJAY GDP Portal — Ready to run

**Agents / new machines:** start with **`AGENTS.md`**, then this file for local run details. Current product status: `docs/CURRENT_PROJECT_STATUS.md`.

## Open the portal

From the **repository root** (this clone is the app root — there is no nested `mvc/` folder):

```bash
./start-portal.sh
```

Then open: **http://127.0.0.1:8080**

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@pharma.com` | `Admin@1234` |
| Responsible Person | `rp@pharma.com` | `Staff@1234` |
| Manager | `sarah@pharma.com` | `Staff@1234` |
| Staff | `james@pharma.com` | `Staff@1234` |

You will be **forced to change the password** on first login (once per machine runtime). Restarting the portal does **not** reset passwords again unless you run:

```bash
GDP_RESET_DEMO=1 ./start-portal.sh
```

```bash
./stop-portal.sh
```

**Windows:** prefer Git Bash or WSL for the shell scripts. Keep `app/config.php` local and gitignored on every device.

## What this ready build includes

### Ops path (use these)
- Purchase Requests → Goods Receiving → Stock Batches
- Sales Orders → Dispatch
- Temperature Excursions (quarantine → deviation → RP disposition with password)
- Returns with validation + change reason
- Qualifications, Technical Agreements, Deviations, CAPAs, MHRA Inspections
- **Partner Qualification Dossier** (checklist + multi-doc upload + licence reviews + RP password e-sign)
- TradeGate requires an approved/conditional qualification dossier for the customer/supplier

### Hardening
- TradeGate on SO / PR / Dispatch / GRN (create + edit) with override reason fields
- AuditService on Returns, TE, Deviations, CAPAs, SO, Dispatch, GRN, Stock, Qual/Tech/Temp/MHRA
- E-sign password re-auth; RP disposition password on Temperature Excursions; RP dossier approval password
- Legacy PO / Delivery / Invoice / Contract **read-only** (writes blocked)
- Accepted GRNs locked (batch provenance protected)
- Feature flags OFF for AI / accounting / QR / cold-chain stubs
- `/uploads` blocked; authenticated `/file/download` with module ACL (includes `uploads/qualifications/`)
- CSP / X-Frame-Options + HTTPS-aware secure cookies
- Migrations applied by `start-portal.sh` / installer as documented for your environment

## Deploy elsewhere (owner-operated)

Upload the **repository application contents** (not a nested `mvc/` assumption), create MySQL DB, visit `/install.php` (runs `install.sql` + `migrations/*.sql`), then log in and change the password.

Agents must **not** access cPanel or production. See `docs/DEPLOYMENT_AND_ROLLBACK.md` and `docs/HOSTED_DEPLOYMENT_SPEC.md`.

See also `START_HERE.md` and `AGENTS.md`.
