#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://127.0.0.1:8100}"
EMAIL="${EMAIL:-admin@pharma.com}"
PASSWORD="${PASSWORD:-Admin@1234}"
COOKIE="${COOKIE:-/tmp/aarjay_gdp_cookie.txt}"
OUT="${OUT:-/tmp/aarjay_gdp_smoke.html}"

routes=(
  "/" "/supplier" "/customer" "/product" "/sales-order" "/dispatch" "/purchase-request" "/goods-receiving"
  "/batch" "/batch/recall" "/deviation" "/capa" "/change-control" "/sop" "/document-control" "/forms-templates"
  "/risk-assessment" "/complaint" "/recall" "/falsified-medicine" "/defective-stock" "/audit" "/gdp-gap-analysis"
  "/training-matrix" "/sop-signoff" "/training-record" "/premises-equipment" "/premises-check" "/cleaning-log"
  "/pest-control" "/fire-safety" "/accounts" "/accounts/payment-tracker" "/accounts/vat-report" "/accounts/credit-notes"
  "/contact-directory" "/communication-log" "/technical-agreement" "/return" "/qualification" "/mhra-inspection" "/account-reopening" "/company-sites"
  "/accounting-integration" "/advanced/reports" "/advanced/qr-labels" "/cold-chain-import" "/system-health"
)

echo "Logging in to $BASE_URL as $EMAIL"
curl -s -c "$COOKIE" -o /dev/null "$BASE_URL/login"
curl -s -b "$COOKIE" -c "$COOKIE" -o /dev/null -d "email=$EMAIL&password=$PASSWORD" "$BASE_URL/login"

fail=0
for route in "${routes[@]}"; do
  code=$(curl -s -b "$COOKIE" -o "$OUT" -w "%{http_code}" "$BASE_URL$route")
  if grep -Eiq "Fatal error|Parse error|Warning:|Notice:|Uncaught" "$OUT"; then
    echo "FAIL $route HTTP $code PHP output error"
    fail=1
  elif [[ "$code" != "200" ]]; then
    echo "FAIL $route HTTP $code"
    fail=1
  else
    echo "OK   $route"
  fi
done

if [[ "$fail" -ne 0 ]]; then
  echo "Smoke test failed. See $OUT for last response."
  exit 1
fi

echo "Smoke test passed."
