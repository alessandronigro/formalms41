# 🔐 Gestione Certificati SSL Wildcard - formazioneintermediari.com

## 📋 Panoramica

Sistema automatico per la gestione dei certificati SSL wildcard per il dominio `*.formazioneintermediari.com` su 3 VPS.

### Architettura

```
VPS1 (37.60.231.2) - SERVER PRINCIPALE
├── Ottiene certificato wildcard da Let's Encrypt
├── Usa Cloudflare DNS Challenge
└── Distribuisce certificati a VPS2 e VPS3

VPS2 (www.formazioneintermediari.com)
└── Riceve certificati da VPS1

VPS3 (rbcms.formazioneintermediari.com)
└── Riceve certificati da VPS1
```

### Domini Coperti

Il certificato wildcard `*.formazioneintermediari.com` copre:
- ✅ `formazioneintermediari.com` (dominio principale)
- ✅ `www.formazioneintermediari.com` (VPS2)
- ✅ `rbcms.formazioneintermediari.com` (VPS3)
- ✅ `report.formazioneintermediari.com` (VPS3)
- ✅ `ifad*.formazioneintermediari.com` (VPS1)
- ✅ `efad*.formazioneintermediari.com` (VPS1)
- ✅ `microelearning.formazioneintermediari.com` (VPS1)
- ✅ **Qualsiasi altro sottodominio futuro**

---

## 📁 File e Script

### Script Principali

1. **`renew_and_distribute_wildcard_cert.sh`**
   - Percorso: `/var/www/formalms41/customscripts/`
   - Funzione: Rinnova certificato e distribuisce su tutti i VPS
   - Esecuzione: Automatica (cron) o manuale
   - Log: `/var/log/certbot-wildcard.log`

2. **`setup_ssh_access.sh`**
   - Percorso: `/var/www/formalms41/customscripts/`
   - Funzione: Configura accesso SSH senza password
   - Esecuzione: **Una sola volta** (setup iniziale)

### File di Configurazione

- **Cloudflare API Token**: `/etc/letsencrypt/secrets/cloudflare.ini`
  - Contiene: `dns_cloudflare_api_token = sJ-hhRI7G8baK8GZrDAahpMwPf_KRejTxKYjVgNs`
  - Permessi: `600` (solo root)

- **Certificati**: `/etc/letsencrypt/live/formazioneintermediari.com/`
  - `fullchain.pem` - Certificato completo (da usare in Apache)
  - `privkey.pem` - Chiave privata (da usare in Apache)
  - `cert.pem` - Solo certificato
  - `chain.pem` - Catena certificati

---

## 🚀 Funzionamento Automatico

### Cron Job

```bash
# Eseguito automaticamente il 1° di ogni mese alle 3:00 AM
0 3 1 * * /var/www/formalms41/customscripts/renew_and_distribute_wildcard_cert.sh
```

### Processo di Rinnovo Automatico

1. **VPS1 - Rinnovo Certificato**
   - Certbot contatta Let's Encrypt
   - Usa Cloudflare DNS Challenge per validare il dominio
   - Attende 60 secondi per propagazione DNS
   - Scarica nuovo certificato
   - Ricarica Apache su VPS1

2. **VPS1 → VPS2 - Distribuzione**
   - Copia certificati via SSH/SCP
   - Ricarica Apache su VPS2

3. **VPS1 → VPS3 - Distribuzione**
   - Copia certificati via SSH/SCP
   - Ricarica Apache su VPS3

4. **Log e Notifiche**
   - Tutto viene registrato in `/var/log/certbot-wildcard.log`

---

## 🔧 Setup Iniziale (Da Fare Una Sola Volta)

### STEP 1: Configurazione SSH

```bash
sudo /var/www/formalms41/customscripts/setup_ssh_access.sh
```

**Cosa fa:**
- Genera chiave SSH su VPS1 (se non esiste)
- Copia la chiave pubblica su VPS2 e VPS3
- Permette connessioni SSH senza password

**Password richieste:**
- VPS2: `Giuseppe78`
- VPS3: `*Giuseppe78`

### STEP 2: Primo Rinnovo Manuale

```bash
sudo /var/www/formalms41/customscripts/renew_and_distribute_wildcard_cert.sh
```

**Cosa fa:**
- Ottiene il certificato wildcard da Let's Encrypt
- Lo distribuisce su tutti e 3 i VPS
- Riavvia Apache su tutti i server

### STEP 3: Aggiornamento Configurazioni Apache

**Su ogni VPS**, modifica i file di configurazione Apache:

#### VPS1 (questo server)
File: `/etc/apache2/sites-available/*-le-ssl.conf`

```apache
SSLCertificateFile /etc/letsencrypt/live/formazioneintermediari.com/fullchain.pem
SSLCertificateKeyFile /etc/letsencrypt/live/formazioneintermediari.com/privkey.pem
```

#### VPS2 (www.formazioneintermediari.com)
File: `/etc/apache2/sites-available/*-le-ssl.conf`

```apache
SSLCertificateFile /etc/letsencrypt/live/formazioneintermediari.com/fullchain.pem
SSLCertificateKeyFile /etc/letsencrypt/live/formazioneintermediari.com/privkey.pem
```

#### VPS3 (rbcms.formazioneintermediari.com)
File: `/etc/apache2/sites-available/*-le-ssl.conf`

```apache
SSLCertificateFile /etc/letsencrypt/live/formazioneintermediari.com/fullchain.pem
SSLCertificateKeyFile /etc/letsencrypt/live/formazioneintermediari.com/privkey.pem
```

### STEP 4: Riavvio Apache

**Su ogni VPS:**
```bash
sudo systemctl reload apache2
```

---

## 🔍 Verifica e Monitoraggio

### Verifica Certificato Installato

```bash
# Su VPS1
certbot certificates -d formazioneintermediari.com

# Verifica scadenza
openssl x509 -in /etc/letsencrypt/live/formazioneintermediari.com/cert.pem -noout -dates
```

### Controllo Log

```bash
# Log rinnovi
tail -f /var/log/certbot-wildcard.log

# Log Certbot
tail -f /var/log/letsencrypt/letsencrypt.log
```

### Test Manuale Distribuzione

```bash
# Esegui lo script manualmente
sudo /var/www/formalms41/customscripts/renew_and_distribute_wildcard_cert.sh
```

### Verifica Connessione SSH ai VPS Remoti

```bash
# Test VPS2
ssh root@www.formazioneintermediari.com "echo 'VPS2 OK'"

# Test VPS3
ssh root@rbcms.formazioneintermediari.com "echo 'VPS3 OK'"
```

---

## 🆘 Troubleshooting

### Problema: Certificato non si rinnova

**Causa possibile:** API Token Cloudflare scaduto o errato

**Soluzione:**
1. Verifica token in `/etc/letsencrypt/secrets/cloudflare.ini`
2. Genera nuovo token su Cloudflare Dashboard
3. Aggiorna il file

### Problema: Distribuzione fallisce su VPS2/VPS3

**Causa possibile:** Chiave SSH non configurata

**Soluzione:**
```bash
sudo /var/www/formalms41/customscripts/setup_ssh_access.sh
```

### Problema: Apache non si riavvia

**Causa possibile:** Errore nella configurazione Apache

**Soluzione:**
```bash
# Verifica configurazione
sudo apache2ctl configtest

# Controlla log errori
sudo tail -f /var/log/apache2/error.log
```

### Ripristino Certificati Precedenti

Se qualcosa va storto, puoi ripristinare i certificati a pagamento di ssls.com:

**Su ogni VPS:**
```apache
# Ripristina i percorsi vecchi nei file di configurazione Apache
SSLCertificateFile /path/to/old/certificate.crt
SSLCertificateKeyFile /path/to/old/private.key
```

```bash
sudo systemctl reload apache2
```

---

## 📊 Vantaggi del Sistema

### ✅ Risparmio Economico
- **Prima**: Certificati a pagamento da ssls.com
- **Dopo**: Certificati gratuiti da Let's Encrypt
- **Risparmio annuale**: ~€100-200/anno

### ✅ Automazione Completa
- Rinnovo automatico ogni mese
- Distribuzione automatica su tutti i VPS
- Zero intervento manuale

### ✅ Copertura Totale
- Un solo certificato wildcard copre tutti i sottodomini
- Presente, futuri e qualsiasi combinazione

### ✅ Sicurezza
- Certificati sempre aggiornati
- Nessun rischio di scadenza
- Crittografia moderna

---

## 📅 Calendario Manutenzione

| Attività | Frequenza | Automatico | Note |
|----------|-----------|------------|------|
| Rinnovo certificato | Mensile (1° del mese, 3:00 AM) | ✅ Sì | Cron job |
| Distribuzione VPS2/VPS3 | Mensile (dopo rinnovo) | ✅ Sì | Automatico |
| Verifica log | Trimestrale | ❌ No | Manuale |
| Backup certificati | Mensile | ❌ No | Opzionale |

---

## 🔐 Sicurezza

### Permessi File

```bash
# Cloudflare credentials
chmod 600 /etc/letsencrypt/secrets/cloudflare.ini
chown root:root /etc/letsencrypt/secrets/cloudflare.ini

# Certificati
chmod 644 /etc/letsencrypt/live/formazioneintermediari.com/*.pem
chmod 600 /etc/letsencrypt/live/formazioneintermediari.com/privkey.pem
```

### Chiavi SSH

```bash
# Chiave privata VPS1
chmod 600 ~/.ssh/id_rsa

# Chiave pubblica VPS1
chmod 644 ~/.ssh/id_rsa.pub
```

---

## 📞 Supporto

### Contatti
- **Email**: supporto@formazioneintermediari.com
- **Server**: VPS1 (37.60.231.2)

### Risorse Utili
- [Let's Encrypt Documentation](https://letsencrypt.org/docs/)
- [Certbot Documentation](https://certbot.eff.org/docs/)
- [Cloudflare API Documentation](https://developers.cloudflare.com/api/)

---

## 📝 Note Finali

- **Validità certificato**: 90 giorni (Let's Encrypt standard)
- **Rinnovo consigliato**: 30 giorni prima della scadenza
- **Rinnovo automatico**: Ogni mese (abbondanza di sicurezza)
- **Backup**: I certificati vecchi vengono mantenuti in `/etc/letsencrypt/archive/`

---

**Documento creato il**: 2026-01-03  
**Ultima modifica**: 2026-01-03  
**Versione**: 1.0
