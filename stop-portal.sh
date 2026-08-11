#!/usr/bin/env bash
set -euo pipefail
RUNTIME="${GDP_RUNTIME:-$HOME/gdp-portal-runtime}"
PHPPID="$RUNTIME/php.pid"
PIDFILE="$RUNTIME/mysql.pid"
SOCKET="$RUNTIME/mysql.sock"

if [[ -f "$PHPPID" ]]; then
  kill "$(cat "$PHPPID")" 2>/dev/null || true
  rm -f "$PHPPID"
fi
lsof -ti:8080 | xargs kill -9 2>/dev/null || true

if [[ -S "$SOCKET" ]]; then
  "$HOME/micromamba/envs/gdp/bin/mysqladmin" --socket="$SOCKET" -uroot shutdown 2>/dev/null || true
fi
if [[ -f "$PIDFILE" ]]; then
  kill "$(cat "$PIDFILE")" 2>/dev/null || true
  rm -f "$PIDFILE"
fi

echo "Portal stopped."
