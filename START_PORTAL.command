#!/bin/bash
cd "$(dirname "$0")"
UID_NUM=$(id -u)
launchctl bootstrap "gui/$UID_NUM" "$HOME/Library/LaunchAgents/com.aarjay.gdp.mysql.plist" 2>/dev/null || true
launchctl bootstrap "gui/$UID_NUM" "$HOME/Library/LaunchAgents/com.aarjay.gdp.php.plist" 2>/dev/null || true
launchctl kickstart -k "gui/$UID_NUM/com.aarjay.gdp.mysql" 2>/dev/null || true
launchctl kickstart -k "gui/$UID_NUM/com.aarjay.gdp.php" 2>/dev/null || true
sleep 2
open "http://127.0.0.1:8080/login"
echo "Portal should be open in your browser."
echo "If not, type this in Safari/Chrome address bar:"
echo "  http://127.0.0.1:8080/login"
echo ""
echo "Login: admin@pharma.com / Admin@1234"
echo ""
read -r -p "Press Enter to close this window (portal keeps running)..."
