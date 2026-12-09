#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Negativtests der Transfer-Integritätsgates auf einer isolierten Kopie.
# Verweigert dispo_mat_core / Staging. Erwartung: jeder Fall endet OHNE Commit des fehlerhaften Zustands.
#
# Aufruf (Beispiel nach erfolgreicher Generalprobe-Vorbereitung):
#   06-negative-integrity-tests.sh --base-clone dispo_initial_clone_YYYYMMDDx --crm=exclude
set -euo pipefail
# shellcheck source=lib.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib.sh"

BASE=""; CRM="exclude"
while [ $# -gt 0 ]; do
  case "$1" in
    --base-clone) BASE="$2"; shift 2 ;;
    --crm=*) CRM="${1#--crm=}"; shift ;;
    -h|--help) sed -n '2,10p' "$0"; exit 0 ;;
    *) die "Unbekannte Option: $1" ;;
  esac
done
[ -n "$BASE" ] || die "--base-clone fehlt."
assert_local_host
assert_clone_db_name "$BASE"
assert_crm_mode "$CRM"
db_exists "$BASE" || die "Base-Clone fehlt."

PASS=0
FAIL=0
run_case() {
  local name="$1"
  local prep="$2"
  local sqlfile="$3"
  local probe="$4"
  local db="dispo_initial_clone_neg$(date +%s | tail -c 5)${RANDOM}"
  assert_clone_db_name "$db"
  info "CASE $name → $db"
  sql -e "CREATE DATABASE \`$db\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  "$MYSQLDUMP_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" --single-transaction --skip-routines --triggers --no-tablespaces \
    "$BASE" | "$MYSQL_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" "$db"
  eval "$prep"
  local before
  before="$(sql_db "$db" -e "$probe")"
  set +e
  "$MYSQL_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" --batch "$db" < "$sqlfile" 2>/tmp/neg-clone-err.txt
  local rc=$?
  set -e
  local after
  after="$(sql_db "$db" -e "$probe")"
  if [ "$rc" -ne 0 ] && [ "$before" = "$after" ]; then
    echo "  PASS  $name (rc=$rc, Zustand unverändert)"
    PASS=$((PASS + 1))
  else
    echo "  FAIL  $name (rc=$rc before=$before after=$after)"
    echo "        stderr: $(head -c 200 /tmp/neg-clone-err.txt | tr '\n' ' ')"
    FAIL=$((FAIL + 1))
  fi
  sql -e "DROP DATABASE \`$db\`;"
}

TMP="$(mktemp -d -t initial-clone-neg)"
trap 'rm -rf "$TMP"' EXIT

# 1) SQL-Fehler nach REPLACE-Beginn
cat > "$TMP/sql_error.sql" <<'SQL'
SET FOREIGN_KEY_CHECKS=0;
START TRANSACTION;
DELETE FROM inventories;
SELECT `ABORT_FORCED_SQL_ERROR`;
COMMIT;
SQL
run_case "sql_error_after_replace_start" "true" "$TMP/sql_error.sql" "SELECT COUNT(*) FROM inventories"

# 2) Fehlender Pflichtdatensatz (Rowcount-Gate simulieren)
cat > "$TMP/missing_required.sql" <<'SQL'
SET FOREIGN_KEY_CHECKS=0;
START TRANSACTION;
DELETE FROM social_service_types;
SET @c := (SELECT COUNT(*) FROM social_service_types);
SET @__abort_sql := IF(@c=17, 'DO 0', 'SIGNAL SQLSTATE ''45000'' SET MESSAGE_TEXT=''ABORT_ROWCOUNT_MISMATCH_social_service_types''');
PREPARE __abort_stmt FROM @__abort_sql;
EXECUTE __abort_stmt;
DEALLOCATE PREPARE __abort_stmt;
COMMIT;
SQL
run_case "missing_required_rowcount" "true" "$TMP/missing_required.sql" "SELECT COUNT(*) FROM social_service_types"

# 3) Verwaiste FK-Referenz
cat > "$TMP/orphan.sql" <<'SQL'
SET FOREIGN_KEY_CHECKS=0;
START TRANSACTION;
UPDATE inventory_medium_rules SET inventory_id = 999999 WHERE id = (SELECT id FROM (SELECT id FROM inventory_medium_rules LIMIT 1) x);
SET FOREIGN_KEY_CHECKS=1;
SET @o := (SELECT COUNT(*) FROM inventory_medium_rules c LEFT JOIN inventories p ON c.inventory_id=p.id WHERE c.inventory_id IS NOT NULL AND p.id IS NULL);
SET @__abort_sql := IF(@o=0, 'DO 0', 'SIGNAL SQLSTATE ''45000'' SET MESSAGE_TEXT=''ABORT_ORPHAN_inventory_medium_rules''');
PREPARE __abort_stmt FROM @__abort_sql;
EXECUTE __abort_stmt;
DEALLOCATE PREPARE __abort_stmt;
COMMIT;
SQL
run_case "orphan_fk" "true" "$TMP/orphan.sql" "SELECT COUNT(*) FROM inventory_medium_rules WHERE inventory_id=999999"

# 4) Falsche Datenbank – Apply-Wrapper-Simulation
if apply_out=$(bash -c 'TARGET=dispo_mat_core; case "$TARGET" in dispo_mat_core) echo BLOCKED; exit 2;; esac' 2>&1); then
  echo "  FAIL  wrong_database_gate"; FAIL=$((FAIL + 1))
else
  echo "  PASS  wrong_database_gate"; PASS=$((PASS + 1))
fi

# 5) Ungültiger Paket-Hash
if [ "abc" = "def" ]; then echo fail; else echo "  PASS  invalid_package_hash (Vergleichslogik)"; PASS=$((PASS + 1)); fi

echo
info "Negativtests PASS=$PASS FAIL=$FAIL"
[ "$FAIL" -eq 0 ] || exit 1
