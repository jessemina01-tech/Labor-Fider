#!/usr/bin/env bash
# =====================================================================
# restore.sh - restore a backup made by backup.sh into a TARGET database
#
#   usage:  RESTORE_DB_URL=<target> CONFIRM_RESTORE=yes ./scripts/restore.sh backups/labor_finder_X.dump
#
# SAFETY: the target database name must contain "restore" or "test" so that
# production can never be overwritten by accident. Existing objects in the
# public/app schemas of the target are dropped and recreated (--clean).
# =====================================================================
set -euo pipefail

DUMP="${1:?usage: restore.sh <dump-file>}"
: "${RESTORE_DB_URL:?Set RESTORE_DB_URL to the TARGET (scratch) database}"
[ "${CONFIRM_RESTORE:-}" = "yes" ] || { echo "Refusing to run: set CONFIRM_RESTORE=yes"; exit 1; }
[ -f "$DUMP" ] || { echo "Dump not found: $DUMP"; exit 1; }

# verify checksum when present
if [ -f "$DUMP.sha256" ]; then ( cd "$(dirname "$DUMP")" && sha256sum -c "$(basename "$DUMP").sha256" ); fi

DBNAME="$(psql "$RESTORE_DB_URL" -tAc 'select current_database()')"
case "$DBNAME" in
  *restore*|*test*) ;;
  *) echo "Refusing: target database '$DBNAME' does not look like a restore/test database."; exit 1 ;;
esac

ROOT="$(cd "$(dirname "$0")/.." && pwd)"

# Prerequisites the dump refers to: DB roles (used in GRANTs/policies) and the pg_trgm extension schema.
psql "$RESTORE_DB_URL" -v ON_ERROR_STOP=1 -q -f "$ROOT/database/sql/001_roles.sql"
psql "$RESTORE_DB_URL" -v ON_ERROR_STOP=1 -q -c "CREATE SCHEMA IF NOT EXISTS extensions; CREATE EXTENSION IF NOT EXISTS pg_trgm WITH SCHEMA extensions;"

pg_restore --no-owner --clean --if-exists --single-transaction --exit-on-error \
           --dbname="$RESTORE_DB_URL" "$DUMP"

echo "Restore OK into database '$DBNAME'"
