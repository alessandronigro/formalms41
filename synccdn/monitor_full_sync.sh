#!/bin/bash
# Monitor Full Sync Progress

LOG_FILE=$(ls -t /tmp/full_sync_*.log 2>/dev/null | head -1)

if [ -z "$LOG_FILE" ]; then
    echo "❌ Nessun log trovato"
    exit 1
fi

echo "📊 MONITORAGGIO SINCRONIZZAZIONE SCORM"
echo "======================================"
echo "Log file: $LOG_FILE"
echo ""

# Verifica se il processo è in esecuzione
if ps aux | grep -v grep | grep "full_sync_cdn.php" > /dev/null; then
    echo "✅ Processo ATTIVO"
    ps aux | grep -v grep | grep "full_sync_cdn.php" | awk '{print "   PID: "$2" | CPU: "$3"% | MEM: "$4"%"}'
else
    echo "⏹️  Processo COMPLETATO"
fi

echo ""
echo "📈 PROGRESSO:"
echo "-------------"

# Conta cartelle processate
PROCESSING=$(grep -c "^--- Processing:" "$LOG_FILE")
echo "   Cartelle in elaborazione: $PROCESSING"

# Conta video caricati
UPLOADED=$(grep -c "HTTP Code: 201" "$LOG_FILE")
echo "   Video caricati su CDN: $UPLOADED"

# Conta HTML generati (approssimativo)
HTML_GEN=$(grep -c "HTML ✓" "$LOG_FILE" 2>/dev/null || echo "0")
echo "   HTML generati: $HTML_GEN"

# Conta errori
ERRORS=$(grep -c "✗" "$LOG_FILE")
echo "   Errori: $ERRORS"

echo ""
echo "📝 ULTIME 10 RIGHE:"
echo "-------------------"
tail -10 "$LOG_FILE"

echo ""
echo "💾 Dimensione log: $(du -h "$LOG_FILE" | cut -f1)"

# Se completato, mostra riepilogo
if grep -q "=== FULL SYNC COMPLETED ===" "$LOG_FILE"; then
    echo ""
    echo "🎉 SINCRONIZZAZIONE COMPLETATA!"
    echo "==============================="
    grep -A 10 "=== FULL SYNC COMPLETED ===" "$LOG_FILE"
fi
