#!/bin/bash

# Script per rinnovare certificato wildcard rb-academy.it
# VPS: 167.86.110.96 (vmi415621.contaboserver.net)

set -e

DOMAIN="rb-academy.it"
EMAIL="supporto@rb-academy.it"
CLOUDFLARE_INI="/etc/letsencrypt/secrets/cloudflare-rb-academy.ini"
CERT_DIR="/etc/letsencrypt/live/$DOMAIN"
LOG_FILE="/var/log/certbot-rb-academy-wildcard.log"

echo "========================================" | tee -a "$LOG_FILE"
echo "🔐 Rinnovo certificato wildcard rb-academy.it - $(date)" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"

# Verifica che il file cloudflare.ini esista
if [ ! -f "$CLOUDFLARE_INI" ]; then
    echo "❌ Errore: File $CLOUDFLARE_INI non trovato!" | tee -a "$LOG_FILE"
    exit 1
fi

# Verifica permessi del file (deve essere 600)
chmod 600 "$CLOUDFLARE_INI"

# Installa il plugin Cloudflare se non presente
if ! dpkg -l | grep -q python3-certbot-dns-cloudflare; then
    echo "📦 Installazione plugin Cloudflare per Certbot..." | tee -a "$LOG_FILE"
    apt-get update >> "$LOG_FILE" 2>&1
    apt-get install -y python3-certbot-dns-cloudflare >> "$LOG_FILE" 2>&1
fi

# Rinnova il certificato
echo "" | tee -a "$LOG_FILE"
echo "🚀 Rinnovo certificato wildcard..." | tee -a "$LOG_FILE"
certbot certonly \
  --dns-cloudflare \
  --dns-cloudflare-credentials "$CLOUDFLARE_INI" \
  --dns-cloudflare-propagation-seconds 60 \
  -d "$DOMAIN" \
  -d "*.$DOMAIN" \
  --email "$EMAIL" \
  --agree-tos \
  --non-interactive \
  --keep-until-expiring \
  >> "$LOG_FILE" 2>&1

if [ $? -eq 0 ]; then
    echo "✅ Certificato rinnovato con successo!" | tee -a "$LOG_FILE"
else
    echo "❌ Errore durante il rinnovo del certificato" | tee -a "$LOG_FILE"
    exit 1
fi

# Ricarica Apache
echo "" | tee -a "$LOG_FILE"
echo "🔄 Ricaricamento Apache..." | tee -a "$LOG_FILE"
systemctl reload apache2
echo "✅ Apache ricaricato!" | tee -a "$LOG_FILE"

# Riepilogo
echo "" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"
echo "✅ RINNOVO COMPLETATO!" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
echo "📋 Informazioni certificato:" | tee -a "$LOG_FILE"
certbot certificates -d "$DOMAIN" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
echo "📍 Domini coperti:" | tee -a "$LOG_FILE"
echo "  - rb-academy.it" | tee -a "$LOG_FILE"
echo "  - www.rb-academy.it" | tee -a "$LOG_FILE"
echo "  - efad.rb-academy.it" | tee -a "$LOG_FILE"
echo "  - assiac.rb-academy.it" | tee -a "$LOG_FILE"
echo "  - *.rb-academy.it (tutti i sottodomini)" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
