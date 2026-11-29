#!/usr/bin/env bash
# =====================================================================
# restore_test.sh - full recovery drill: backup -> restore into scratch DB -> verify
#
#   BACKUP_DB_URL   source (e.g. Supabase, owner role)
#   RESTORE_DB_URL  scratch database that already exists, e.g. a LOCAL one:
#                   createdb labor_finder_restore_test
#                   RESTORE_DB_URL=postgresql://postgres:<pw>@localhost:5432/labor_finder_restore_test
# =====================================================================
set -euo pipefail
cd "$(dirname "$0")/.."

./scripts/backup.sh
LATEST="$(ls -t "${BACKUP_DIR:-./backups}"/labor_finder_*.dump | head -1)"
CONFIRM_RESTORE=yes ./scripts/restore.sh "$LATEST"
./scripts/verify_restore.sh
