#!/bin/bash

# Script per configurare l'accesso SSH senza password ai VPS remoti
# Questo permette la distribuzione automatica dei certificati

echo "🔑 Configurazione accesso SSH per distribuzione certificati"
echo "==========================================================="

VPS2_HOST="www.formazioneintermediari.com"
VPS2_USER="root"

VPS3_HOST="rbcms.formazioneintermediari.com"
VPS3_USER="root"

# Genera chiave SSH se non esiste
if [ ! -f ~/.ssh/id_rsa ]; then
    echo "📝 Generazione chiave SSH..."
    ssh-keygen -t rsa -b 4096 -f ~/.ssh/id_rsa -N ""
    echo "✅ Chiave SSH generata!"
else
    echo "✅ Chiave SSH già esistente"
fi

echo ""
echo "📤 Configurazione accesso a VPS2 ($VPS2_HOST)..."
echo "Inserisci la password quando richiesto: Giuseppe78"
ssh-copy-id -o StrictHostKeyChecking=no "$VPS2_USER@$VPS2_HOST"

if [ $? -eq 0 ]; then
    echo "✅ Accesso SSH configurato per VPS2!"
else
    echo "⚠️ Errore durante la configurazione di VPS2"
fi

echo ""
echo "📤 Configurazione accesso a VPS3 ($VPS3_HOST)..."
echo "Inserisci la password quando richiesto: *Giuseppe78"
ssh-copy-id -o StrictHostKeyChecking=no "$VPS3_USER@$VPS3_HOST"

if [ $? -eq 0 ]; then
    echo "✅ Accesso SSH configurato per VPS3!"
else
    echo "⚠️ Errore durante la configurazione di VPS3"
fi

echo ""
echo "=========================================="
echo "✅ CONFIGURAZIONE COMPLETATA!"
echo "=========================================="
echo ""
echo "🧪 Test connessione VPS2..."
ssh -o StrictHostKeyChecking=no "$VPS2_USER@$VPS2_HOST" "echo 'Connessione VPS2 OK!'"

echo ""
echo "🧪 Test connessione VPS3..."
ssh -o StrictHostKeyChecking=no "$VPS3_USER@$VPS3_HOST" "echo 'Connessione VPS3 OK!'"

echo ""
echo "✅ Tutto pronto! Ora puoi eseguire:"
echo "   /var/www/formalms41/customscripts/renew_and_distribute_wildcard_cert.sh"
