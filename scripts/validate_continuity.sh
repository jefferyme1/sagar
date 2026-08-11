#!/usr/bin/env bash
# Continuity validation — documentation/config presence only.
# Does not touch PHP app code, databases, or hosting.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
fail=0
require() {
  if [[ ! -e "$1" ]]; then
    echo "MISSING: $1"
    fail=1
  else
    echo "OK: $1"
  fi
}

echo "=== Cross-device continuity file check ==="
require "AGENTS.md"
require "VERSION.txt"
require ".cursor/agents/portal-manager.md"
require ".cursor/agents/portal-analyst.md"
require ".cursor/agents/portal-builder.md"
require ".cursor/agents/portal-reviewer.md"
require ".cursor/rules/01-project-governance.mdc"
require ".cursor/rules/02-safe-development-workflow.mdc"
require ".cursor/rules/03-gdp-logic-protection.mdc"
require "docs/AARJAY_MASTER_HANDOVER.md"
require "docs/CURRENT_PROJECT_STATUS.md"
require "docs/DECISION_LOG.md"
require "docs/DEPLOYMENT_AND_ROLLBACK.md"
require "docs/UX_REDESIGN_BRIEF.md"
require "docs/ENGINEERING_STANDARD.md"
require "MASTER_SPEC.md"
require "SESSION_HANDOFF.md"
require "START_HERE.md"
require "RUN_ME.md"

# Stale absolute-path smoke (operational docs only)
for f in AGENTS.md START_HERE.md RUN_ME.md docs/CURRENT_PROJECT_STATUS.md docs/AARJAY_MASTER_HANDOVER.md; do
  if grep -E '/Users/sagar/|~/Downloads/AARJAY_GDP_Portal' "$f" >/dev/null 2>&1; then
    echo "STALE PATH in $f"
    fail=1
  fi
done

if grep -q 'master-spec\.mdc\|portal-context\.mdc\|module-redesign-notes\.mdc' AGENTS.md docs/AARJAY_MASTER_HANDOVER.md docs/CURRENT_PROJECT_STATUS.md 2>/dev/null; then
  echo "STALE RULE NAME referenced in continuity docs"
  fail=1
fi

if [[ "$fail" -ne 0 ]]; then
  echo "=== FAILED ==="
  exit 1
fi
echo "=== PASSED ==="
