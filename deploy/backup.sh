#!/usr/bin/env bash
set -euo pipefail

STAMP=$(date +%F)
TARGET=/var/backups/sepu
mkdir -p "$TARGET"

mysqldump --single-transaction --routines db_sepu | gzip > "$TARGET/db-$STAMP.sql.gz"
tar -czf "$TARGET/storage-$STAMP.tgz" -C /var/www/sepu storage/app

find "$TARGET" -type f -mtime +30 -delete