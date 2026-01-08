#!/bin/bash

# Script per ottenere/rinnovare certificato wildcard per formazioneintermediari.com
# Usa Cloudflare DNS challenge con Certbot

set -e

DOMAIN="formazioneintermediari.com"
EMAIL="supporto@formazioneintermediari.com"
CLOUDFLARE_INI="/etc/letsencrypt/secrets/cloudflare.ini"

echo "🔐 Rinnovo certificato wildcard per *.$DOMAIN"
echo "=============================================="

# Verifica che il file cloudflare.ini esista
if [ ! -f "$CLOUDFLARE_INI" ]; then
    echo "❌ Errore: File $CLOUDFLARE_INI non trovato!"
    exit 1
fi

# Verifica permessi del file (deve essere 600)
chmod 600 "$CLOUDFLARE_INI"

# Installa il plugin Cloudflare se non presente
if ! dpkg -l | grep -q python3-certbot-dns-cloudflare; then
    echo "📦 Installazione plugin Cloudflare per Certbot..."
    apt-get update
    apt-get install -y python3-certbot-dns-cloudflare
fi

# Ottieni o rinnova il certificato
echo "🚀 Esecuzione Certbot..."
certbot certonly \
  --dns-cloudflare \
  --dns-cloudflare-credentials "$CLOUDFLARE_INI" \
  --dns-cloudflare-propagation-seconds 60 \
  -d "$DOMAIN" \
  -d "*.$DOMAIN" \
  --email "$EMAIL" \
  --agree-tos \
  --non-interactive \
  --keep-until-expiring

# Ricarica Apache se il certificato è stato rinnovato
if [ $? -eq 0 ]; then
    echo "✅ Certificato ottenuto/rinnovato con successo!"
    echo "📍 Percorso certificato: /etc/letsencrypt/live/$DOMAIN/"
    echo ""
    echo "🔄 Ricaricamento Apache..."
    systemctl reload apache2
    echo "✅ Apache ricaricato!"
else
    echo "❌ Errore durante l'ottenimento/rinnovo del certificato"
    exit 1
fi

echo ""
echo "📋 Informazioni certificato:"
certbot certificates -d "$DOMAIN"
