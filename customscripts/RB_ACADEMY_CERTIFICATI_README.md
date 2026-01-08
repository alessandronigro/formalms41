# 🔐 Gestione Certificati SSL Wildcard - rb-academy.it

## 📋 Panoramica

Sistema automatico per la gestione del certificato SSL wildcard per il dominio `*.rb-academy.it`.

### Architettura

```
VPS (167.86.110.96) - vmi415621.contaboserver.net
├── Ottiene certificato wildcard da Let's Encrypt
├── Usa Cloudflare DNS Challenge
└── Gestisce tutti i sottodomini rb-academy.it
```

### Domini Coperti

Il certificato wildcard `*.rb-academy.it` copre:
- ✅ `rb-academy.it` (dominio principale)
- ✅ `www.rb-academy.it` (CNAME)
- ✅ `efad.rb-academy.it`
- ✅ `assiac.rb-academy.it`
- ✅ **Qualsiasi altro sottodominio futuro**

---

## 📁 File e Script (sul VPS 167.86.110.96)

### Script Principali

1. **`renew_rb_academy_wildcard.sh`**
   - Percorso: `/var/www/customscripts/`
   - Funzione: Rinnova certificato wildcard
   - Esecuzione: Automatica (cron) o manuale
   - Log: `/var/log/certbot-rb-academy-wildcard.log`

### File di Configurazione

- **Cloudflare API Credentials**: `/etc/letsencrypt/secrets/cloudflare-rb-academy.ini`
  - Contiene: `dns_cloudflare_email` e `dns_cloudflare_api_key` (Global API Key)
  - Permessi: `600` (solo root)

---

## 🚀 Funzionamento Automatico

### Cron Job

```bash
# Eseguito automaticamente il 1° di ogni mese alle 3:30 AM
30 3 1 * * /var/www/customscripts/renew_rb_academy_wildcard.sh
```

---

## 🔍 Comandi Utili

### Verifica scadenza certificato
```bash
openssl x509 -in /etc/letsencrypt/live/rb-academy.it/cert.pem -noout -dates
```

### Test rinnovo manuale
```bash
/var/www/customscripts/renew_rb_academy_wildcard.sh
```

### Log errori
```bash
tail -f /var/log/certbot-rb-academy-wildcard.log
```
