# Migration Guide - SCORM CDN Scripts Reorganization

## Data Migrazione
2026-01-01

## Obiettivo
Riorganizzare tutti gli script CDN e i template SCORM in una cartella dedicata `/var/www/formalms41/synccdn/` per una migliore organizzazione del progetto.

## Struttura Precedente

```
/var/www/formalms41/
├── auto_sync_cdn.php
├── full_sync_cdn.php
├── webhook_sync_cdn.php
├── bunny_config.php
├── bunny_test.php
├── monitor_sync_status.php
├── test_single_folder.php
├── cdn_sync_status.json
├── master.html
├── master_reference.html
├── masterfinemodulo.html
└── lib/
    └── BunnyStorage.php
```

## Nuova Struttura

```
/var/www/formalms41/synccdn/
├── bunny_config.php
├── cdn_sync_status.json
├── webhook_sync.log
├── README.md
├── lib/
│   └── BunnyStorage.php
├── scripts/
│   ├── full_sync_cdn.php
│   ├── auto_sync_cdn.php
│   ├── webhook_sync_cdn.php
│   ├── test_single_folder.php
│   ├── monitor_sync_status.php
│   └── bunny_test.php
└── templates/
    ├── master.html
    ├── master_reference.html
    ├── masterfinemodulo.html
    └── filecopy/ (se presente)
```

## File Spostati

### Script CDN
- ✅ `auto_sync_cdn.php` → `synccdn/scripts/auto_sync_cdn.php`
- ✅ `full_sync_cdn.php` → `synccdn/scripts/full_sync_cdn.php`
- ✅ `webhook_sync_cdn.php` → `synccdn/scripts/webhook_sync_cdn.php`
- ✅ `bunny_test.php` → `synccdn/scripts/bunny_test.php`
- ✅ `monitor_sync_status.php` → `synccdn/scripts/monitor_sync_status.php`
- ✅ `test_single_folder.php` → `synccdn/scripts/test_single_folder.php`

### Configurazione e Librerie
- ✅ `bunny_config.php` → `synccdn/bunny_config.php`
- ✅ `lib/BunnyStorage.php` → `synccdn/lib/BunnyStorage.php`

### Template SCORM
- ✅ `master.html` → `synccdn/templates/master.html`
- ✅ `master_reference.html` → `synccdn/templates/master_reference.html`
- ✅ `masterfinemodulo.html` → `synccdn/templates/masterfinemodulo.html`

### File di Stato
- ✅ `cdn_sync_status.json` → `synccdn/cdn_sync_status.json`

## Modifiche ai Path nei File

### full_sync_cdn.php
```diff
- require_once __DIR__ . '/lib/BunnyStorage.php';
+ require_once __DIR__ . '/../lib/BunnyStorage.php';

- if (file_exists('/var/www/formalms41/bunny_config.php')) {
-     require_once '/var/www/formalms41/bunny_config.php';
- } elseif (file_exists(__DIR__ . '/bunny_config.php')) {
-     require_once __DIR__ . '/bunny_config.php';
- }
+ if (file_exists(__DIR__ . '/../bunny_config.php')) {
+     require_once __DIR__ . '/../bunny_config.php';
+ } elseif (file_exists('/var/www/formalms41/bunny_config.php')) {
+     require_once '/var/www/formalms41/bunny_config.php';
+ }

- $templateBasePath = '/var/www/docebo2/parserscormphp/SCORM1.3';
+ $templateBasePath = __DIR__ . '/../templates';

- $syncLogFile = '/var/www/formalms41/cdn_sync_status.json';
+ $syncLogFile = __DIR__ . '/../cdn_sync_status.json';
```

### auto_sync_cdn.php
```diff
- require_once __DIR__ . '/lib/BunnyStorage.php';
+ require_once __DIR__ . '/../lib/BunnyStorage.php';
+ require_once __DIR__ . '/../bunny_config.php';

- $scormBasePath = SCORM_BASE_PATH;
+ $scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';

- $syncLogFile = __DIR__ . '/cdn_sync_status.json';
+ $syncLogFile = __DIR__ . '/../cdn_sync_status.json';

- $templatePath = '/var/www/docebo2/parserscormphp/SCORM1.3/master.html';
+ $templatePath = __DIR__ . '/../templates/master.html';

- $templatePath = '/var/www/docebo2/parserscormphp/SCORM1.3/masterfinemodulo.html';
+ $templatePath = __DIR__ . '/../templates/masterfinemodulo.html';
```

### webhook_sync_cdn.php
```diff
- require_once __DIR__ . '/lib/BunnyStorage.php';
+ require_once __DIR__ . '/../lib/BunnyStorage.php';
+ require_once __DIR__ . '/../bunny_config.php';

- $scormBasePath = SCORM_BASE_PATH;
+ $scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';

- $logFile = __DIR__ . '/webhook_sync.log';
+ $logFile = __DIR__ . '/../webhook_sync.log';

- $syncLogFile = __DIR__ . '/cdn_sync_status.json';
+ $syncLogFile = __DIR__ . '/../cdn_sync_status.json';

- $templatePath = '/var/www/docebo2/parserscormphp/SCORM1.3/master.html';
+ $templatePath = __DIR__ . '/../templates/master.html';

- $templatePath = '/var/www/docebo2/parserscormphp/SCORM1.3/masterfinemodulo.html';
+ $templatePath = __DIR__ . '/../templates/masterfinemodulo.html';
```

## Azioni Richieste

### 1. Aggiorna Cron Jobs

Se hai configurato cron jobs, aggiorna i path:

**Vecchio:**
```bash
*/30 * * * * /usr/bin/php /var/www/formalms41/auto_sync_cdn.php >> /var/log/scorm_sync.log 2>&1
```

**Nuovo:**
```bash
*/30 * * * * /usr/bin/php /var/www/formalms41/synccdn/scripts/auto_sync_cdn.php >> /var/log/scorm_sync.log 2>&1
```

### 2. Aggiorna Webhook URL

Se utilizzi il webhook, aggiorna l'URL:

**Vecchio:**
```
https://tuodominio.it/webhook_sync_cdn.php
```

**Nuovo:**
```
https://tuodominio.it/synccdn/scripts/webhook_sync_cdn.php
```

### 3. Aggiorna Script Personalizzati

Se hai script che richiamano questi file, aggiorna i path:

```bash
# Vecchio
php /var/www/formalms41/full_sync_cdn.php

# Nuovo
php /var/www/formalms41/synccdn/scripts/full_sync_cdn.php
```

### 4. Configura Apache (se necessario)

Se vuoi accedere al webhook via web, aggiungi un alias in Apache:

```apache
Alias /synccdn /var/www/formalms41/synccdn

<Directory /var/www/formalms41/synccdn>
    Options -Indexes +FollowSymLinks
    AllowOverride None
    Require all granted
    
    # Blocca accesso diretto a file sensibili
    <FilesMatch "(bunny_config\.php|cdn_sync_status\.json|webhook_sync\.log)$">
        Require all denied
    </FilesMatch>
</Directory>
```

## Verifica Post-Migrazione

### 1. Test Syntax
```bash
php -l /var/www/formalms41/synccdn/scripts/full_sync_cdn.php
php -l /var/www/formalms41/synccdn/scripts/auto_sync_cdn.php
php -l /var/www/formalms41/synccdn/scripts/webhook_sync_cdn.php
```

✅ **Risultato:** Tutti i file passano il controllo sintassi

### 2. Test Bunny Connection
```bash
php /var/www/formalms41/synccdn/scripts/bunny_test.php
```

### 3. Test Single Folder
```bash
php /var/www/formalms41/synccdn/scripts/test_single_folder.php nome_cartella_test
```

### 4. Verifica Template
```bash
ls -lh /var/www/formalms41/synccdn/templates/
```

Dovrebbe mostrare:
- master.html
- master_reference.html
- masterfinemodulo.html

### 5. Verifica Permessi
```bash
ls -la /var/www/formalms41/synccdn/
```

Se necessario:
```bash
sudo chown -R www-data:www-data /var/www/formalms41/synccdn/
sudo chmod -R 755 /var/www/formalms41/synccdn/
```

## Rollback (se necessario)

Se riscontri problemi, puoi ripristinare la struttura precedente:

```bash
# Sposta i file indietro
mv /var/www/formalms41/synccdn/scripts/*.php /var/www/formalms41/
mv /var/www/formalms41/synccdn/lib/BunnyStorage.php /var/www/formalms41/lib/
mv /var/www/formalms41/synccdn/bunny_config.php /var/www/formalms41/
mv /var/www/formalms41/synccdn/cdn_sync_status.json /var/www/formalms41/
mv /var/www/formalms41/synccdn/templates/*.html /var/www/formalms41/

# Rimuovi directory synccdn
rm -rf /var/www/formalms41/synccdn/
```

Poi ripristina i path originali nei file PHP.

## Vantaggi della Nuova Struttura

✅ **Organizzazione:** Tutti i file CDN in un'unica cartella  
✅ **Manutenibilità:** Più facile trovare e modificare script  
✅ **Portabilità:** Facile spostare l'intera cartella synccdn  
✅ **Sicurezza:** Possibilità di proteggere l'intera cartella con .htaccess  
✅ **Documentazione:** README.md centralizzato  
✅ **Separazione:** Script separati dai file core di FormaLMS  

## Note

- Lo stato di sincronizzazione (`cdn_sync_status.json`) è stato preservato
- I backup esistenti (`.backup_original`) rimangono nelle cartelle SCORM
- Nessun impatto sui corsi SCORM esistenti
- I template sono ora indipendenti da `/var/www/docebo2`

## Supporto

Per problemi o domande sulla migrazione, consulta:
- [README.md](file:///var/www/formalms41/synccdn/README.md)
- [Refactoring Summary](file:///root/.gemini/antigravity/brain/62b0e9e2-b432-4fde-a354-9e69359f4847/refactoring_summary.md)
- [Testing Guide](file:///root/.gemini/antigravity/brain/62b0e9e2-b432-4fde-a354-9e69359f4847/testing_guide.md)
