#!/bin/bash

# Configuration
STORAGE_ZONE="rbbackup"
# PLEASE REPLACE WITH YOUR ACTUAL STORAGE ZONE PASSWORD/API KEY
ACCESS_KEY="818f1f99-3a62-432a-9f6d6fe73d94-4300-451c" 
DATE=$(date +%Y-%m-%d)
BACKUP_DIR="/var/www/formalms41/backups/temp_db_dumps_once"
LOG_FILE="/var/www/formalms41/backups/backup_once_log.txt"

# Ensure backup directory exists
mkdir -p "$BACKUP_DIR"

# Database Credentials
DB_USER="rbuser"
DB_PASS="bargab"

# Target Config
SERVER="10.0.0.3"
DB="newformazionein"

log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

log_message "Starting one-off backup for $DB..."

FILE_NAME="${SERVER}_${DB}_ONE_OFF_${DATE}.sql.gz"
FILE_PATH="$BACKUP_DIR/$FILE_NAME"

log_message "Backing up database: $DB from $SERVER"

# Dump and zip
if mysqldump -h "$SERVER" -u "$DB_USER" -p"$DB_PASS" --single-transaction --quick --lock-tables=false "$DB" 2>> "$LOG_FILE" | gzip > "$FILE_PATH"; then
    log_message "Database $DB dumped successfully. Uploading to BunnyCDN..."
    
    # Upload to BunnyCDN
    HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" --request PUT \
        --url "https://storage.bunnycdn.com/$STORAGE_ZONE/$FILE_NAME" \
        --header "AccessKey: $ACCESS_KEY" \
        --header "Content-Type: application/octet-stream" \
        --upload-file "$FILE_PATH")
    
    if [ "$HTTP_CODE" -eq 201 ]; then
        log_message "Upload successful for $FILE_NAME"
    else
        log_message "Upload failed for $FILE_NAME. HTTP Code: $HTTP_CODE"
    fi
    
    rm -f "$FILE_PATH"
else
    log_message "Failed to dump database $DB on $SERVER"
fi

log_message "One-off backup process completed."
