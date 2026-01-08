#!/bin/bash

# Script per rinnovare certificato wildcard e distribuirlo su tutti i VPS
# VPS1 (questo): 37.60.231.2 - ifad*.formazioneintermediari.com
# VPS2: www.formazioneintermediari.com
# VPS3: rbcms.formazioneintermediari.com

set -e

DOMAIN="formazioneintermediari.com"
EMAIL="supporto@formazioneintermediari.com"
CLOUDFLARE_INI="/etc/letsencrypt/secrets/cloudflare.ini"
CERT_DIR="/etc/letsencrypt/live/$DOMAIN"

# Configurazione VPS remoti
VPS2_HOST="www.formazioneintermediari.com"
VPS2_USER="root"
VPS2_CERT_DIR="/etc/letsencrypt/live/$DOMAIN"

VPS3_HOST="rbcms.formazioneintermediari.com"
VPS3_USER="root"
VPS3_CERT_DIR="/etc/letsencrypt/live/$DOMAIN"

LOG_FILE="/var/log/certbot-wildcard.log"

echo "========================================" | tee -a "$LOG_FILE"
echo "🔐 Rinnovo certificato wildcard - $(date)" | tee -a "$LOG_FILE"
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

# STEP 1: Rinnova il certificato su VPS1
echo "" | tee -a "$LOG_FILE"
echo "🚀 STEP 1: Rinnovo certificato su VPS1..." | tee -a "$LOG_FILE"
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
    echo "✅ Certificato rinnovato con successo su VPS1!" | tee -a "$LOG_FILE"
else
    echo "❌ Errore durante il rinnovo del certificato" | tee -a "$LOG_FILE"
    exit 1
fi

# STEP 2: Ricarica Apache su VPS1
echo "" | tee -a "$LOG_FILE"
echo "🔄 Ricaricamento Apache su VPS1..." | tee -a "$LOG_FILE"
systemctl reload apache2
echo "✅ Apache ricaricato su VPS1!" | tee -a "$LOG_FILE"

# STEP 3: Distribuisci certificati su VPS2
echo "" | tee -a "$LOG_FILE"
echo "📤 STEP 2: Distribuzione certificati su VPS2 ($VPS2_HOST)..." | tee -a "$LOG_FILE"

# Crea directory remota se non esiste
ssh -o StrictHostKeyChecking=no "$VPS2_USER@$VPS2_HOST" "mkdir -p $VPS2_CERT_DIR" >> "$LOG_FILE" 2>&1

# Copia i certificati
scp -o StrictHostKeyChecking=no \
  "$CERT_DIR/fullchain.pem" \
  "$CERT_DIR/privkey.pem" \
  "$CERT_DIR/chain.pem" \
  "$CERT_DIR/cert.pem" \
  "$VPS2_USER@$VPS2_HOST:$VPS2_CERT_DIR/" >> "$LOG_FILE" 2>&1

if [ $? -eq 0 ]; then
    echo "✅ Certificati copiati su VPS2!" | tee -a "$LOG_FILE"
    
    # Riavvia Apache su VPS2
    echo "🔄 Ricaricamento Apache su VPS2..." | tee -a "$LOG_FILE"
    ssh -o StrictHostKeyChecking=no "$VPS2_USER@$VPS2_HOST" "systemctl reload apache2" >> "$LOG_FILE" 2>&1
    echo "✅ Apache ricaricato su VPS2!" | tee -a "$LOG_FILE"
else
    echo "⚠️ Errore durante la copia su VPS2" | tee -a "$LOG_FILE"
fi

# STEP 4: Distribuisci certificati su VPS3
echo "" | tee -a "$LOG_FILE"
echo "📤 STEP 3: Distribuzione certificati su VPS3 ($VPS3_HOST)..." | tee -a "$LOG_FILE"

# Crea directory remota se non esiste
ssh -o StrictHostKeyChecking=no "$VPS3_USER@$VPS3_HOST" "mkdir -p $VPS3_CERT_DIR" >> "$LOG_FILE" 2>&1

# Copia i certificati
scp -o StrictHostKeyChecking=no \
  "$CERT_DIR/fullchain.pem" \
  "$CERT_DIR/privkey.pem" \
  "$CERT_DIR/chain.pem" \
  "$CERT_DIR/cert.pem" \
  "$VPS3_USER@$VPS3_HOST:$VPS3_CERT_DIR/" >> "$LOG_FILE" 2>&1

if [ $? -eq 0 ]; then
    echo "✅ Certificati copiati su VPS3!" | tee -a "$LOG_FILE"
    
    # Riavvia Apache su VPS3
    echo "🔄 Ricaricamento Apache su VPS3..." | tee -a "$LOG_FILE"
    ssh -o StrictHostKeyChecking=no "$VPS3_USER@$VPS3_HOST" "systemctl reload apache2" >> "$LOG_FILE" 2>&1
    echo "✅ Apache ricaricato su VPS3!" | tee -a "$LOG_FILE"
else
    echo "⚠️ Errore durante la copia su VPS3" | tee -a "$LOG_FILE"
fi

# STEP 5: Riepilogo
echo "" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"
echo "✅ RINNOVO E DISTRIBUZIONE COMPLETATI!" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
echo "📋 Informazioni certificato:" | tee -a "$LOG_FILE"
certbot certificates -d "$DOMAIN" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
echo "📍 Certificati distribuiti su:" | tee -a "$LOG_FILE"
echo "  - VPS1: 37.60.231.2 (questo server)" | tee -a "$LOG_FILE"
echo "  - VPS2: $VPS2_HOST" | tee -a "$LOG_FILE"
echo "  - VPS3: $VPS3_HOST" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
