#!/usr/bin/env bash
# =====================================================================
# verify_restore.sh - compare SOURCE and RESTORED databases
#   BACKUP_DB_URL (source)  and  RESTORE_DB_URL (restored copy)
# Checks: table list, row counts per table, and the number of indexes,
# constraints, triggers and RLS policies. Exit code 1 on any difference.
# =====================================================================
set -euo pipefail
: "${BACKUP_DB_URL:?}" "${RESTORE_DB_URL:?}"

TABLES="users worker_profiles skills worker_skills job_requests reviews user_photos personal_access_tokens"
fail=0

q() { psql "$1" -tAc "$2"; }

echo "Table                 source   restored"
for t in $TABLES; do
  a="$(q "$BACKUP_DB_URL"  "select count(*) from public.$t")"
  b="$(q "$RESTORE_DB_URL" "select count(*) from public.$t" 2>/dev/null || echo MISSING)"
  mark="OK"; [ "$a" = "$b" ] || { mark="MISMATCH"; fail=1; }
  printf "%-20s %8s %10s   %s\n" "$t" "$a" "$b" "$mark"
done

meta() {
  q "$1" "select 'indexes='      || count(*) from pg_indexes  where schemaname='public'
          union all select 'constraints=' || count(*) from pg_constraint c join pg_namespace n on n.oid=c.connamespace where n.nspname='public'
          union all select 'triggers='    || count(*) from pg_trigger t join pg_class r on r.oid=t.tgrelid join pg_namespace n on n.oid=r.relnamespace where n.nspname='public' and not t.tgisinternal
          union all select 'policies='    || count(*) from pg_policies where schemaname='public'
          union all select 'functions='   || count(*) from pg_proc p join pg_namespace n on n.oid=p.pronamespace where n.nspname in ('public','app')"
}
echo; echo "Schema objects (source vs restored):"
if diff <(meta "$BACKUP_DB_URL") <(meta "$RESTORE_DB_URL"); then meta "$RESTORE_DB_URL" | tr '\n' ' '; echo; echo "  -> identical"; else fail=1; fi

[ $fail -eq 0 ] && echo && echo "VERIFY PASSED: restored database matches the source." || { echo "VERIFY FAILED"; exit 1; }
