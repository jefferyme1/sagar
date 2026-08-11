# IQ — Installation Qualification (template)

**System:** AARJAY GDP Portal  
**Status:** Template  

## Checks

| Step | Expected | Result | Initials |
|------|----------|--------|----------|
| PHP lint | `scripts/php_lint_all.sh` pass | | |
| Migrations | Floor ≥ 286 via `run_migrations.php` | | |
| Manifest | `make_manifest.sh` + `sign_manifest.sh` + `verify_release.sh` | | |
| Backup/restore | `scripts/prove_restore.sh` PASS | | |
| System health | `/system-health` floor OK | | |
| Private storage | `storage/private/.htaccess` deny present | | |

## Approval

| Role | Name | Date |
|------|------|------|
| Executor | | |
| Reviewer | | |
| RP | | |
