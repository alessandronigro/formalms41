# ✅ CERTIFICATO WILDCARD INSTALLATO CON SUCCESSO!

## 🎉 Stato Attuale

Il certificato wildcard `*.formazioneintermediari.com` è stato:
- ✅ Ottenuto da Let's Encrypt (GRATIS!)
- ✅ Installato su VPS1 (37.60.231.2)
- ✅ Distribuito su VPS2 (www.formazioneintermediari.com)
- ✅ Distribuito su VPS3 (rbcms.formazioneintermediari.com)
- ✅ Apache riavviato su tutti e 3 i server
- ✅ Rinnovo automatico configurato (1° di ogni mese alle 3:00 AM)

**Scadenza**: 3 Aprile 2026 (89 giorni)
**Percorso certificati**: `/etc/letsencrypt/live/formazioneintermediari.com/`

---

## ⚠️ PROSSIMI PASSI - Aggiornamento Configurazioni Apache

### Nota Importante
I certificati sono stati copiati su tutti e 3 i VPS, ma **devi ancora aggiornare le configurazioni Apache** per usarli.

Attualmente i VPS stanno ancora usando i vecchi certificati a pagamento di ssls.com.

---

## 📋 OPZIONE 1: Aggiornamento Manuale (SICURO)

### VPS1 (questo server - 37.60.231.2)

1. **Trova i file di configurazione Apache**:
   ```bash
   ls -la /etc/apache2/sites-available/*formazioneintermediari*.conf
   ls -la /etc/apache2/sites-available/*ifad*.conf
   ls -la /etc/apache2/sites-available/*efad*.conf
   ```

2. **Modifica ogni file** e aggiorna le righe SSL:
   ```apache
   SSLCertificateFile /etc/letsencrypt/live/formazioneintermediari.com/fullchain.pem
   SSLCertificateKeyFile /etc/letsencrypt/live/formazioneintermediari.com/privkey.pem
   ```

3. **Testa la configurazione**:
   ```bash
   sudo apache2ctl configtest
   ```

4. **Se OK, riavvia Apache**:
   ```bash
   sudo systemctl reload apache2
   ```

### VPS2 (www.formazioneintermediari.com)

1. **Connettiti via SSH**:
   ```bash
   ssh root@www.formazioneintermediari.com
   ```

2. **Trova i file di configurazione**:
   ```bash
   ls -la /etc/apache2/sites-available/*formazioneintermediari*.conf
   ```

3. **Modifica e aggiorna le righe SSL** (come sopra)

4. **Testa e riavvia Apache** (come sopra)

### VPS3 (rbcms.formazioneintermediari.com)

1. **Connettiti via SSH**:
   ```bash
   ssh root@rbcms.formazioneintermediari.com
   ```

2. **Trova i file di configurazione**:
   ```bash
   ls -la /etc/apache2/sites-available/*formazioneintermediari*.conf
   ls -la /etc/apache2/sites-available/*rbcms*.conf
   ls -la /etc/apache2/sites-available/*report*.conf
   ```

3. **Modifica e aggiorna le righe SSL** (come sopra)

4. **Testa e riavvia Apache** (come sopra)

---

## 📋 OPZIONE 2: Script Automatico (VELOCE ma da testare)

Posso creare uno script che aggiorna automaticamente tutte le configurazioni Apache su tutti e 3 i VPS.

**Vantaggi**:
- Veloce
- Automatico
- Aggiorna tutto in una volta

**Svantaggi**:
- Potrebbe sovrascrivere configurazioni personalizzate
- Richiede test accurato

**Se vuoi questa opzione, fammi sapere e creo lo script!**

---

## 🔍 Verifica Certificato

Dopo aver aggiornato le configurazioni Apache, verifica che il certificato sia attivo:

```bash
# Test da browser
https://www.formazioneintermediari.com
https://rbcms.formazioneintermediari.com
https://report.formazioneintermediari.com
https://ifad.formazioneintermediari.com

# Test da terminale
openssl s_client -connect www.formazioneintermediari.com:443 -servername www.formazioneintermediari.com | grep "subject="
```

Dovresti vedere:
- **Issuer**: Let's Encrypt
- **Expiry**: 3 Aprile 2026

---

## 🔄 Rinnovo Automatico

Il certificato si rinnoverà automaticamente:
- **Quando**: 1° di ogni mese alle 3:00 AM
- **Cosa fa**: 
  1. Rinnova certificato su VPS1
  2. Copia su VPS2 e VPS3
  3. Riavvia Apache su tutti i server
- **Log**: `/var/log/certbot-wildcard.log`

**Controlla i log periodicamente**:
```bash
tail -f /var/log/certbot-wildcard.log
```

---

## 🆘 Rollback (se qualcosa va storto)

Se i nuovi certificati causano problemi, puoi tornare ai vecchi:

1. **Ripristina le vecchie righe SSL** nei file di configurazione Apache
2. **Riavvia Apache**:
   ```bash
   sudo systemctl reload apache2
   ```

I vecchi certificati ssls.com dovrebbero essere ancora presenti sul server.

---

## 💰 Risparmio

**Prima**: ~€100-200/anno per certificati ssls.com
**Dopo**: €0/anno (Let's Encrypt è gratis!)

---

## 📞 Prossimi Step

1. ✅ **FATTO**: Certificato wildcard installato
2. ✅ **FATTO**: Rinnovo automatico configurato
3. ⏳ **DA FARE**: Aggiornare configurazioni Apache (Opzione 1 o 2)
4. ⏳ **DA FARE**: Testare tutti i domini
5. ⏳ **DA FARE**: Verificare rinnovo automatico (controllare log il 1° febbraio)

---

**Vuoi che proceda con l'Opzione 2 (script automatico) o preferisci fare manualmente (Opzione 1)?**
