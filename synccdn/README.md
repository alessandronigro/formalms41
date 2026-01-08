# SCORM CDN Sync - Directory Structure

Questa cartella contiene tutti gli script e i template per la sincronizzazione dei corsi SCORM con Bunny CDN.

## Struttura Directory

```
synccdn/
├── bunny_config.php          # Configurazione Bunny CDN
├── cdn_sync_status.json      # Stato sincronizzazione (generato automaticamente)
├── webhook_sync.log          # Log webhook (generato automaticamente)
├── lib/
│   └── BunnyStorage.php      # Libreria client Bunny CDN
├── scripts/
│   ├── full_sync_cdn.php     # Sincronizzazione completa di tutti i corsi
│   ├── auto_sync_cdn.php     # Sincronizzazione automatica (cron)
│   ├── webhook_sync_cdn.php  # Webhook per sincronizzazione immediata
│   ├── duration.php          # Calcolo durata video corsi SCORM
│   ├── test_single_folder.php # Test su singola cartella
│   ├── monitor_sync_status.php # Monitor stato sincronizzazione
│   └── bunny_test.php        # Test connessione Bunny CDN
└── templates/
    ├── master.html           # Template HTML per slide video
    ├── masterfinemodulo.html # Template HTML per pagina finale
    ├── master_reference.html # Template di riferimento
    └── filecopy/             # File da copiare in ogni corso (se presente)
```

## Configurazione

### 1. Bunny CDN

Modifica `bunny_config.php` con le tue credenziali:

```php
<?php
define('BUNNY_STORAGE_API_KEY', 'your-api-key-here');
define('BUNNY_STORAGE_ZONE', 'your-storage-zone-name');
define('BUNNY_PULL_ZONE_URL', 'https://your-pull-zone.b-cdn.net');
define('SCORM_BASE_PATH', '/var/www/formalms41/files/appLms/scorm');
```

### 2. Template Files

I template HTML utilizzano i seguenti placeholder che vengono sostituiti automaticamente:

- `<<number>>` - Numero della slide corrente
- `<<numberprev>>` - Numero della slide precedente
- `<<numbernext>>` - Nome file della slide successiva
- `<<totalpage>>` - Numero totale di pagine
- `,1,78,0,0,0,` - Dati SCORM tracking
- `actionSetPos(78)` - Posizione SCORM

## Script Disponibili

### Full Sync (Sincronizzazione Completa)

Sincronizza **tutti** i corsi SCORM con il CDN.

```bash
php /var/www/formalms41/synccdn/scripts/full_sync_cdn.php
```

**Caratteristiche:**
- Processa tutte le cartelle SCORM
- Salta cartelle già sincronizzate
- Rinomina cartelle con spazi
- Copia file template
- Genera HTML con CDN + fallback locale
- Upload video su Bunny CDN
- Salva stato in `cdn_sync_status.json`

### Auto Sync (Sincronizzazione Automatica)

Sincronizza solo **nuove** cartelle o cartelle con nuovi video.

```bash
php /var/www/formalms41/synccdn/scripts/auto_sync_cdn.php
```

**Configurazione Cron:**
```bash
# Esegui ogni 30 minuti
*/30 * * * * /usr/bin/php /var/www/formalms41/synccdn/scripts/auto_sync_cdn.php >> /var/log/scorm_sync.log 2>&1
```

**Caratteristiche:**
- Processa max 5 cartelle per esecuzione
- Rileva nuove cartelle
- Rileva nuovi video in cartelle esistenti
- Più leggero del full sync

### Webhook Sync (Sincronizzazione Immediata)

Endpoint HTTP per sincronizzazione immediata dopo upload FTP.

**URL:** `https://tuodominio.it/synccdn/scripts/webhook_sync_cdn.php`

**Metodi:**
- POST: `{"folder": "nome_cartella"}`
- GET: `?folder=nome_cartella`

**Esempio cURL:**
```bash
curl -X POST https://tuodominio.it/synccdn/scripts/webhook_sync_cdn.php \
  -H "Content-Type: application/json" \
  -d '{"folder": "corso_esempio"}'
```

**Response:**
```json
{
  "success": true,
  "folder": "corso_esempio",
  "video_count": 5,
  "stats": {
    "videos_uploaded": 5,
    "html_generated": 5,
    "errors": 0,
    "skipped": 0
  },
  "message": "Sync completed successfully"
}
```

### Test Single Folder

Testa la sincronizzazione su una singola cartella.

```bash
php /var/www/formalms41/synccdn/scripts/test_single_folder.php nome_cartella
```

### Monitor Sync Status

Visualizza lo stato di sincronizzazione di tutti i corsi.

```bash
php /var/www/formalms41/synccdn/scripts/monitor_sync_status.php
```

### Bunny Test

Testa la connessione a Bunny CDN.

```bash
php /var/www/formalms41/synccdn/scripts/bunny_test.php
```

### Duration Calculator

Calcola la durata totale dei video in un corso SCORM e aggiorna il database.

**Uso Standalone - Singolo Corso:**
```bash
php /var/www/formalms41/synccdn/scripts/duration.php nome_cartella
```

**Uso Standalone - Tutti i Corsi con Durata Mancante:**
```bash
php /var/www/formalms41/synccdn/scripts/duration.php
```

**Integrazione Automatica:**

Il calcolo della durata è automaticamente integrato in:
- ✅ `full_sync_cdn.php` - Calcola durata per ogni corso sincronizzato
- ✅ `auto_sync_cdn.php` - Calcola durata per nuovi corsi
- ✅ `webhook_sync_cdn.php` - Calcola durata dopo sync webhook

**Caratteristiche:**
- Usa libreria getID3 per analizzare file video
- Supporta formati: MP4, WebM, AVI, MOV, MKV
- Aggiorna automaticamente il database `learning_scorm_package`
- Può essere usato come libreria PHP (`require_once 'duration.php'`)

**Esempio Output:**
```
Calculating duration for: corso_esempio
Duration: 1234 seconds
DB Updated: Yes
```

## Funzionalità Principali

### 1. Generazione HTML con CDN Fallback

Gli script generano automaticamente tag video HTML5 con doppia sorgente:

```html
<video id='html5video4865' width='672px' height='352px' autoplay='true' onended='trivNextPage()' controls>
  <source src='https://cdn.example.com/corso/video1.mp4' type='video/mp4'>
  <source src='media/video1.mp4' type='video/mp4'>
  Il tuo browser non supporta il tag video.
</video>
```

Il browser prova prima il CDN, se fallisce usa il file locale.

### 2. Navigazione SCORM

- **Prima slide:** Il pulsante "Precedente" punta alla slide 1 (non a slide 0)
- **Ultima slide:** Il pulsante "Successivo" punta a `fine_modulo.html`
- **Slide intermedie:** Navigazione sequenziale normale

### 3. Backup Automatico

Prima di modificare un file HTML esistente, viene creato un backup:
- `file.html.backup_original` - Backup originale (full_sync)
- `file.html.backup_webhook` - Backup webhook

### 4. Tracking Stato

Il file `cdn_sync_status.json` tiene traccia di:
- Data ultima sincronizzazione
- Numero di video
- Video caricati
- HTML generati
- Errori

## Refactoring da VB.NET

Questi script sono stati refactorizzati dal codice VB.NET originale `ParserScorm_Click`.

**Miglioramenti rispetto al VB.NET:**
- ✅ Integrazione CDN con fallback automatico
- ✅ Tracking stato sincronizzazione
- ✅ Idempotenza (non sovrascrive file già sincronizzati)
- ✅ Batch processing automatico
- ✅ Webhook per trigger immediato
- ✅ Logging dettagliato
- ✅ Gestione errori migliorata

**Documentazione completa:**
- [Refactoring Summary](file:///root/.gemini/antigravity/brain/62b0e9e2-b432-4fde-a354-9e69359f4847/refactoring_summary.md)
- [VB.NET to PHP Mapping](file:///root/.gemini/antigravity/brain/62b0e9e2-b432-4fde-a354-9e69359f4847/vbnet_to_php_mapping.md)
- [Testing Guide](file:///root/.gemini/antigravity/brain/62b0e9e2-b432-4fde-a354-9e69359f4847/testing_guide.md)

## Troubleshooting

### Template non trovati

```bash
# Verifica che i template esistano
ls -lh /var/www/formalms41/synccdn/templates/
```

### Errori di permessi

```bash
# Imposta permessi corretti
sudo chown -R www-data:www-data /var/www/formalms41/synccdn/
sudo chmod -R 755 /var/www/formalms41/synccdn/
```

### CDN non raggiungibile

```bash
# Testa la connessione
php /var/www/formalms41/synccdn/scripts/bunny_test.php
```

### Placeholder non sostituiti

Verifica che i template contengano esattamente `<<placeholder>>` (con doppie parentesi angolari).

## Manutenzione

### Pulizia Log

```bash
# Pulisci log webhook
> /var/www/formalms41/synccdn/webhook_sync.log

# Pulisci stato sincronizzazione (ATTENZIONE: ri-sincronizzerà tutto)
rm /var/www/formalms41/synccdn/cdn_sync_status.json
```

### Aggiornamento Template

1. Modifica i file in `templates/`
2. Esegui full sync per rigenerare tutti gli HTML:
   ```bash
   php /var/www/formalms41/synccdn/scripts/full_sync_cdn.php
   ```

## Note

- I video vengono caricati su CDN solo se non esistono già
- Gli HTML vengono rigenerati solo se mancanti o se il numero di video cambia
- Il sistema è idempotente: può essere eseguito più volte senza problemi
- I backup vengono creati solo la prima volta (non vengono sovrascritti)
