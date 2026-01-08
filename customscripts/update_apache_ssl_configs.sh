#!/bin/bash

# Script per aggiornare automaticamente le configurazioni Apache
# su tutti e 3 i VPS per usare i certificati wildcard Let's Encrypt

set -e

CERT_PATH="/etc/letsencrypt/live/formazioneintermediari.com"
FULLCHAIN="$CERT_PATH/fullchain.pem"
PRIVKEY="$CERT_PATH/privkey.pem"

VPS2_HOST="www.formazioneintermediari.com"
VPS2_USER="root"

VPS3_HOST="rbcms.formazioneintermediari.com"
VPS3_USER="root"

LOG_FILE="/var/log/apache-ssl-update.log"

echo "========================================" | tee -a "$LOG_FILE"
echo "🔧 Aggiornamento configurazioni Apache SSL" | tee -a "$LOG_FILE"
echo "Data: $(date)" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"

# Funzione per aggiornare configurazione Apache
update_apache_ssl() {
    local host=$1
    local user=$2
    local vps_name=$3
    
    echo "" | tee -a "$LOG_FILE"
    echo "📝 Aggiornamento $vps_name ($host)..." | tee -a "$LOG_FILE"
    
    # Crea script remoto per aggiornare le configurazioni
    cat > /tmp/update_ssl_${vps_name}.sh << 'EOFSCRIPT'
#!/bin/bash

CERT_PATH="/etc/letsencrypt/live/formazioneintermediari.com"
FULLCHAIN="$CERT_PATH/fullchain.pem"
PRIVKEY="$CERT_PATH/privkey.pem"

echo "🔍 Ricerca file di configurazione Apache..."

# Trova tutti i file di configurazione SSL
SSL_CONFIGS=$(grep -rl "SSLCertificateFile" /etc/apache2/sites-available/ 2>/dev/null | grep -E "\.conf$" || true)

if [ -z "$SSL_CONFIGS" ]; then
    echo "⚠️ Nessun file di configurazione SSL trovato"
    exit 0
fi

echo "📋 File trovati:"
echo "$SSL_CONFIGS"

# Backup delle configurazioni
BACKUP_DIR="/root/apache_ssl_backup_$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"
echo "💾 Backup in: $BACKUP_DIR"

for config in $SSL_CONFIGS; do
    echo ""
    echo "🔧 Elaborazione: $config"
    
    # Backup
    cp "$config" "$BACKUP_DIR/"
    
    # Verifica se usa già i certificati wildcard
    if grep -q "$FULLCHAIN" "$config"; then
        echo "✅ Già configurato con certificato wildcard"
        continue
    fi
    
    # Aggiorna SSLCertificateFile
    if grep -q "SSLCertificateFile" "$config"; then
        sed -i.bak "s|^\s*SSLCertificateFile.*|    SSLCertificateFile $FULLCHAIN|g" "$config"
        echo "✅ SSLCertificateFile aggiornato"
    fi
    
    # Aggiorna SSLCertificateKeyFile
    if grep -q "SSLCertificateKeyFile" "$config"; then
        sed -i.bak "s|^\s*SSLCertificateKeyFile.*|    SSLCertificateKeyFile $PRIVKEY|g" "$config"
        echo "✅ SSLCertificateKeyFile aggiornato"
    fi
    
    # Rimuovi SSLCertificateChainFile se presente (non più necessario con fullchain)
    if grep -q "SSLCertificateChainFile" "$config"; then
        sed -i.bak "/SSLCertificateChainFile/d" "$config"
        echo "✅ SSLCertificateChainFile rimosso (non necessario)"
    fi
done

echo ""
echo "🧪 Test configurazione Apache..."
if apache2ctl configtest 2>&1 | grep -q "Syntax OK"; then
    echo "✅ Configurazione Apache OK!"
    
    echo "🔄 Ricaricamento Apache..."
    systemctl reload apache2
    echo "✅ Apache ricaricato!"
    
    echo ""
    echo "📋 Riepilogo modifiche:"
    echo "  - Backup salvato in: $BACKUP_DIR"
    echo "  - Configurazioni aggiornate: $(echo "$SSL_CONFIGS" | wc -l)"
    echo "  - Certificato: $FULLCHAIN"
    echo "  - Chiave privata: $PRIVKEY"
else
    echo "❌ ERRORE nella configurazione Apache!"
    echo "⚠️ Ripristino backup..."
    
    for config in $SSL_CONFIGS; do
        if [ -f "$BACKUP_DIR/$(basename $config)" ]; then
            cp "$BACKUP_DIR/$(basename $config)" "$config"
        fi
    done
    
    echo "✅ Backup ripristinato"
    exit 1
fi
EOFSCRIPT
    
    chmod +x /tmp/update_ssl_${vps_name}.sh
    
    # Copia e esegui lo script sul server remoto
    if [ "$vps_name" = "VPS1" ]; then
        # Esegui localmente
        bash /tmp/update_ssl_${vps_name}.sh | tee -a "$LOG_FILE"
    else
        # Esegui remotamente
        scp -o StrictHostKeyChecking=no /tmp/update_ssl_${vps_name}.sh "$user@$host:/tmp/" >> "$LOG_FILE" 2>&1
        ssh -o StrictHostKeyChecking=no "$user@$host" "bash /tmp/update_ssl_${vps_name}.sh" | tee -a "$LOG_FILE"
        ssh -o StrictHostKeyChecking=no "$user@$host" "rm /tmp/update_ssl_${vps_name}.sh" >> "$LOG_FILE" 2>&1
    fi
    
    rm /tmp/update_ssl_${vps_name}.sh
    
    echo "✅ $vps_name completato!" | tee -a "$LOG_FILE"
}

# STEP 1: Aggiorna VPS1 (locale)
update_apache_ssl "localhost" "root" "VPS1"

# STEP 2: Aggiorna VPS2
update_apache_ssl "$VPS2_HOST" "$VPS2_USER" "VPS2"

# STEP 3: Aggiorna VPS3
update_apache_ssl "$VPS3_HOST" "$VPS3_USER" "VPS3"

# STEP 4: Verifica finale
echo "" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"
echo "🔍 VERIFICA FINALE" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"

echo "" | tee -a "$LOG_FILE"
echo "📊 Test certificati con OpenSSL..." | tee -a "$LOG_FILE"

# Test VPS2
echo "" | tee -a "$LOG_FILE"
echo "VPS2 (www.formazioneintermediari.com):" | tee -a "$LOG_FILE"
echo | openssl s_client -connect www.formazioneintermediari.com:443 -servername www.formazioneintermediari.com 2>/dev/null | openssl x509 -noout -subject -issuer -dates | tee -a "$LOG_FILE"

# Test VPS3
echo "" | tee -a "$LOG_FILE"
echo "VPS3 (rbcms.formazioneintermediari.com):" | tee -a "$LOG_FILE"
echo | openssl s_client -connect rbcms.formazioneintermediari.com:443 -servername rbcms.formazioneintermediari.com 2>/dev/null | openssl x509 -noout -subject -issuer -dates | tee -a "$LOG_FILE"

# Test VPS1
echo "" | tee -a "$LOG_FILE"
echo "VPS1 (ifad.formazioneintermediari.com):" | tee -a "$LOG_FILE"
echo | openssl s_client -connect ifad.formazioneintermediari.com:443 -servername ifad.formazioneintermediari.com 2>/dev/null | openssl x509 -noout -subject -issuer -dates | tee -a "$LOG_FILE"

echo "" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"
echo "✅ AGGIORNAMENTO COMPLETATO!" | tee -a "$LOG_FILE"
echo "========================================" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
echo "📋 Log completo salvato in: $LOG_FILE" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
echo "⚠️ IMPORTANTE:" | tee -a "$LOG_FILE"
echo "  - Verifica che tutti i siti funzionino correttamente" | tee -a "$LOG_FILE"
echo "  - I backup delle vecchie configurazioni sono in /root/apache_ssl_backup_*" | tee -a "$LOG_FILE"
echo "  - In caso di problemi, puoi ripristinare i backup" | tee -a "$LOG_FILE"
echo "" | tee -a "$LOG_FILE"
