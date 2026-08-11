#!/usr/bin/env bash
# Sign MANIFEST.sha256 with OpenSSL (RSA detached signature).
# Generates a keypair under storage/private/release_keys/ if missing (private key gitignored).
set -euo pipefail
cd "$(dirname "$0")/.."
KEY_DIR="storage/private/release_keys"
mkdir -p "$KEY_DIR"
chmod 750 storage/private 2>/dev/null || true
PRIV="$KEY_DIR/release_signing.key"
PUB="RELEASE_PUBLIC_KEY.pem"
if [[ ! -f "$PRIV" ]]; then
  echo "Generating release signing keypair..."
  openssl genrsa -out "$PRIV" 2048
  chmod 600 "$PRIV"
  openssl rsa -in "$PRIV" -pubout -out "$PUB"
  echo "Wrote $PUB (commit this public key)."
fi
if [[ ! -f MANIFEST.sha256 ]]; then
  bash scripts/make_manifest.sh
fi
openssl dgst -sha256 -sign "$PRIV" -out MANIFEST.sha256.sig MANIFEST.sha256
echo "Wrote MANIFEST.sha256.sig"
openssl dgst -sha256 -verify "$PUB" -signature MANIFEST.sha256.sig MANIFEST.sha256
echo "Signature verification OK"
