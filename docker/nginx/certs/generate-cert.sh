#!/usr/bin/env bash
set -euo pipefail

# ──────────────────────────────────────────────
# Generate a self-signed TLS certificate for
# local HTTPS development with Nginx.
# ──────────────────────────────────────────────

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
KEY_FILE="${SCRIPT_DIR}/server.key"
CERT_FILE="${SCRIPT_DIR}/server.crt"

# Check for OpenSSL
if ! command -v openssl &>/dev/null; then
  echo "Error: OpenSSL is not installed or not in PATH." >&2
  echo "Please install OpenSSL and try again." >&2
  exit 1
fi

# Warn before overwriting existing files
if [[ -f "$KEY_FILE" || -f "$CERT_FILE" ]]; then
  echo "Warning: Certificate files already exist:"
  [[ -f "$KEY_FILE" ]]  && echo "  - $KEY_FILE"
  [[ -f "$CERT_FILE" ]] && echo "  - $CERT_FILE"
  read -rp "Overwrite? [y/N] " answer
  if [[ ! "$answer" =~ ^[Yy]$ ]]; then
    echo "Aborted."
    exit 0
  fi
fi

echo "Generating self-signed certificate for localhost..."

openssl req -x509 -nodes -newkey rsa:2048 \
  -keyout "$KEY_FILE" \
  -out "$CERT_FILE" \
  -days 365 \
  -subj "/CN=localhost" \
  -addext "subjectAltName=DNS:localhost,IP:127.0.0.1"

echo ""
echo "Certificate generated successfully:"
echo "  Key:  $KEY_FILE"
echo "  Cert: $CERT_FILE"

echo ""
echo "────────────────────────────────────────────────"
echo " Trust the certificate to avoid browser warnings"
echo "────────────────────────────────────────────────"
echo ""
echo "macOS:"
echo "  sudo security add-trusted-cert -d -r trustRoot \\"
echo "    -k /Library/Keychains/System.keychain $CERT_FILE"
echo ""
echo "Linux (Debian/Ubuntu):"
echo "  sudo cp $CERT_FILE /usr/local/share/ca-certificates/localhost.crt"
echo "  sudo update-ca-certificates"
echo ""
echo "Windows (PowerShell as Administrator):"
echo "  certutil -addstore -f \"ROOT\" $CERT_FILE"
echo ""
