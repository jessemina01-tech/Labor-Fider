#!/usr/bin/env bash
# =====================================================================
# backup.sh - logical backup of the Labor-Finder database with pg_dump
#
#   BACKUP_DB_URL   (required) connection string of the database to back up.
#                   Supabase: use the DIRECT connection / session pooler as the
#                   owner role, e.g. postgresql://postgres:<pw>@db.<ref>.supabase.co:5432/postgres
#   BACKUP_DIR      (optional) output directory, default ./backups
#
# Output: custom-format dump (compressed, restorable with pg_restore) + SHA-256 checksum.
# Requires a pg_dump client whose major version >= the server's.
# =====================================================================
set -euo pipefail

: "${BACKUP_DB_URL:?Set BACKUP_DB_URL (see header of this script)}"
OUT_DIR="${BACKUP_DIR:-./backups}"
mkdir -p "$OUT_DIR"

STAMP="$(date +%Y%m%d_%H%M%S)"
FILE="$OUT_DIR/labor_finder_${STAMP}.dump"

# Only our application schemas. Supabase-managed schemas (auth, storage, ...) are excluded on purpose.
pg_dump --format=custom --no-owner \
        --schema=public --schema=app \
        --dbname="$BACKUP_DB_URL" --file="$FILE"

# Integrity check: the archive must be readable by pg_restore
pg_restore --list "$FILE" > /dev/null
( cd "$OUT_DIR" && sha256sum "$(basename "$FILE")" > "$(basename "$FILE").sha256" )

echo "Backup OK: $FILE ($(du -h "$FILE" | cut -f1))"
