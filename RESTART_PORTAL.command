#!/bin/bash
cd "$(dirname "$0")"
export PATH="$HOME/gdp-portal-runtime/php:$HOME/micromamba/envs/gdp/bin:/usr/bin:/bin:$PATH"
./stop-portal.sh 2>/dev/null || true
./start-portal.sh
