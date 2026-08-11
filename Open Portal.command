#!/bin/bash
# Double-click this file to start the AARJAY GDP Portal and keep it running.
# Leave this Terminal window open while you use the portal.
# Press Ctrl+C in this window to stop.

cd "$(dirname "$0")" || exit 1

export PATH="$HOME/gdp-portal-runtime/php:$HOME/micromamba/envs/gdp/bin:/usr/bin:/bin:$PATH"

echo "============================================"
echo "  Starting AARJAY GDP Portal..."
echo "============================================"
echo ""

./stop-portal.sh 2>/dev/null || true
./start-portal.sh

STATUS=$?
if [[ $STATUS -ne 0 ]]; then
  echo ""
  echo "ERROR: Portal failed to start (exit $STATUS)."
  echo "Press Enter to close..."
  read -r
  exit 1
fi

# Open the login page in the default browser
open "http://127.0.0.1:8080/login" 2>/dev/null || true

echo ""
echo "Browser should open to: http://127.0.0.1:8080/login"
echo ""
echo "  Admin: admin@pharma.com / Admin@1234"
echo "  RP:    rp@pharma.com / Staff@1234"
echo ""
echo ">>> KEEP THIS WINDOW OPEN while using the portal <<<"
echo ">>> Press Ctrl+C here to stop the portal         <<<"
echo ""

# Keep the Terminal session alive so background servers are not cleaned up.
# (Do NOT call stop-portal on Enter — that was stopping the site too early.)
trap 'echo ""; echo "Stopping portal..."; ./stop-portal.sh 2>/dev/null || true; exit 0' INT TERM
while true; do
  # Restart PHP if it died
  if ! curl -s -o /dev/null --connect-timeout 1 "http://127.0.0.1:8080/login" 2>/dev/null; then
    echo "[$(date '+%H:%M:%S')] Portal not responding — restarting..."
    ./start-portal.sh || true
  fi
  sleep 15
done
