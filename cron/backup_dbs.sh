#!/bin/bash

# Configuration
BACKUP_DIR="/var/www/formalms41/backups"
DB_USER="root"
# DB_PASS="" # No password required for root based on verification
DATABASES=("newformazionein" "forma4")
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")

# Create backup directory if it doesn't exist
mkdir -p "$BACKUP_DIR"

# Protect the directory with .htaccess if not present (to prevent web access)
if [ ! -f "$BACKUP_DIR/.htaccess" ]; then
    echo "Deny from all" > "$BACKUP_DIR/.htaccess"
fi

for DB in "${DATABASES[@]}"; do
    FILENAME="${BACKUP_DIR}/${DB}_${TIMESTAMP}.sql.gz"
    
    echo "[$(date)] Starting backup of $DB to $FILENAME..."
    
    # Perform backup
    # Check if password is needed, assuming empty for now based on 'mysql -u root' success
    mysqldump -u "$DB_USER" --single-transaction --quick --lock-tables=false "$DB" 2>/dev/null | gzip > "$FILENAME"
    
    if [ ${PIPESTATUS[0]} -eq 0 ]; then
        echo "[$(date)] Backup of $DB successful."
        
        # Cleanup: Keep only the last 7 backups
        echo "[$(date)] Cleaning up old backups for $DB (keeping recent 7)..."
        
        # Helper to find files, sort by time, skip 7, remove rest.
        # We process files specifically for this DB to avoid removing other DB backups.
        # Use find to print names, sort, then delete.
        # ls -t is simpler for simple filenames in one directory.
        
        # Note: ls output is just filename when no path in arg, or full path if arg has path.
        # We use ls -t "$BACKUP_DIR/${DB}_"*.sql.gz to get full paths
        
        COUNT=$(ls -1 "${BACKUP_DIR}/${DB}_"*.sql.gz 2>/dev/null | wc -l)
        
        if [ "$COUNT" -gt 7 ]; then
             ls -1t "${BACKUP_DIR}/${DB}_"*.sql.gz | tail -n +8 | xargs rm -f
             echo "[$(date)] Old backups removed."
        else
             echo "[$(date)] Fewer than 7 backups exist, no cleanup needed."
        fi
    else
        echo "[$(date)] Backup of $DB failed!"
        # Remove empty gz file if created
        rm -f "$FILENAME"
    fi
done

echo "[$(date)] Backup process completed."
