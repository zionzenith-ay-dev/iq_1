#!/usr/bin/env bash
# IQSkool — nightly database backup: a consistent physical copy with mariabackup, prepared, compressed, checksummed,
# copied off-site, and pruned after BACKUP_KEEP_DAYS. Exits non-zero on any failure so cron alerts.
#
# Usage:    scripts/backup.sh            (on the database server, as a user that can run mariabackup)
# Env:      BACKUP_DIR (default /srv/backups/mariadb), BACKUP_KEEP_DAYS (14), BACKUP_REMOTE (e.g. s3://iqs-backups-prod/mariadb;
#           empty = keep local only), MARIADB_BACKUP_USER / MARIADB_BACKUP_PASSWORD (read from /etc/iqskool/backup.env)
# Schedule: nightly 01:30 WAT; restore test monthly (docs/runbooks/restore-backup.md).
# Step 0.2 · docs/deployment.md §7
set -euo pipefail

[ -f /etc/iqskool/backup.env ] && . /etc/iqskool/backup.env
BACKUP_DIR="${BACKUP_DIR:-/srv/backups/mariadb}"
KEEP_DAYS="${BACKUP_KEEP_DAYS:-14}"
REMOTE="${BACKUP_REMOTE:-}"
STAMP="$(date -u +%Y-%m-%dT%H%MZ)"
WORK="$BACKUP_DIR/work-$STAMP"
ARCHIVE="$BACKUP_DIR/iqskool-$STAMP.tar.zst"

mkdir -p "$BACKUP_DIR"
trap 'rm -rf "$WORK"' EXIT
echo "[$(date -u +%FT%TZ)] backup start → $ARCHIVE"

mariabackup --backup --target-dir="$WORK" --user="${MARIADB_BACKUP_USER:?set MARIADB_BACKUP_USER}" --password="${MARIADB_BACKUP_PASSWORD:?set MARIADB_BACKUP_PASSWORD}"
mariabackup --prepare --target-dir="$WORK"
tar -C "$WORK" -cf - . | zstd -q -T0 -19 -o "$ARCHIVE"
sha256sum "$ARCHIVE" > "$ARCHIVE.sha256"
zstd -q -t "$ARCHIVE"   # the archive must read back

if [ -n "$REMOTE" ]; then
  if command -v aws >/dev/null 2>&1; then
    aws s3 cp "$ARCHIVE" "$REMOTE/" --only-show-errors
    aws s3 cp "$ARCHIVE.sha256" "$REMOTE/" --only-show-errors
  elif command -v rclone >/dev/null 2>&1; then
    rclone copy "$ARCHIVE" "$REMOTE" && rclone copy "$ARCHIVE.sha256" "$REMOTE"
  else
    echo "BACKUP_REMOTE is set but neither aws nor rclone is installed" >&2
    exit 2
  fi
fi

find "$BACKUP_DIR" -maxdepth 1 -name 'iqskool-*.tar.zst*' -mtime +"$KEEP_DAYS" -delete
echo "[$(date -u +%FT%TZ)] backup done: $(du -h "$ARCHIVE" | cut -f1)"
