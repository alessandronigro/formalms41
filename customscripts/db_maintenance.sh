#!/bin/bash

# Configuration
LOG_FILE="/var/www/formalms41/logs/db_maintenance.log"
DB_USER="rbuser"
DB_PASS="bargab"
SERVERS=("10.0.0.1" "10.0.0.2" "10.0.0.3")

# Exclude system databases
EXCLUDED_DBS="information_schema|performance_schema|sys|mysql"

log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

log_message "--- Starting Database Maintenance Check ---"

for SERVER in "${SERVERS[@]}"; do
    log_message "Checking Server: $SERVER"
    
    # Get list of databases
    DBS=$(mysql -h "$SERVER" -u "$DB_USER" -p"$DB_PASS" -e "SHOW DATABASES;" 2>/dev/null | grep -Ev "Database|$EXCLUDED_DBS")
    
    if [ -z "$DBS" ]; then
        log_message "  No accessible databases found or connection failed on $SERVER"
        continue
    fi

    for DB in $DBS; do
        log_message "  > Processing database: $DB"
        
        # Run Check, Auto-Repair, and Optimize
        # capturing output to variable to log it cleanly
        OUTPUT=$(mysqlcheck -h "$SERVER" -u "$DB_USER" -p"$DB_PASS" --auto-repair --check --optimize "$DB" 2>&1)
        
        # Check if there were errors/warnings in the output
        if echo "$OUTPUT" | grep -qE "error|Corrupt|fail"; then
            log_message "  ! ISSUES FOUND in $DB:"
            echo "$OUTPUT" >> "$LOG_FILE"
            echo "$OUTPUT" # also print to stdout for manual run visibility
        else
            log_message "    Status: OK (Checked & Optimized)"
        fi
    done
done

log_message "--- Database Maintenance Completed ---"
