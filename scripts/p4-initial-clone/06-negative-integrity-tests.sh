#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Negativtests über den REALEN generierten Apply-Pfad.
# Erwartung: jeder Fall endet OHNE Commit des fehlerhaften Zustands (before==after).
#
# Aufruf:
#   06-negative-integrity-tests.sh --base-clone dispo_initial_clone_YYYYMMDDx --crm=exclude \
#     [--staging-template dispo_initial_clone_restoreproof10]
set -euo pipefail
# shellcheck source=lib.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib.sh"

BASE=""; CRM="exclude"; TEMPLATE=""
while [ $# -gt 0 ]; do
  case "$1" in
    --base-clone) BASE="$2"; shift 2 ;;
    --crm=*) CRM="${1#--crm=}"; shift ;;
    --staging-template) TEMPLATE="$2"; shift 2 ;;
    -h|--help) sed -n '2,10p' "$0"; exit 0 ;;
    *) die "Unbekannte Option: $1" ;;
  esac
done
[ -n "$BASE" ] || die "--base-clone fehlt."
assert_local_host
assert_clone_db_name "$BASE"
assert_crm_mode "$CRM"
db_exists "$BASE" || die "Base-Clone fehlt."
if [ -n "$TEMPLATE" ]; then
  assert_clone_db_name "$TEMPLATE"
  db_exists "$TEMPLATE" || die "Staging-Template fehlt."
fi

SELF_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
TMP="$(mktemp -d -t initial-clone-neg)"
PKG="$TMP/pkg"
trap 'rm -rf "$TMP"' EXIT

info "Baue Cutover-Paket aus $BASE …"
mkdir -p "$PKG"
"$SELF_DIR/05-build-cutover-sql.sh" --clone-db "$BASE" --crm="$CRM" --out "$PKG" >/tmp/neg-build-cutover.log
APPLY="$(ls "$PKG"/apply-transfer.sh)"
TRANSFER="$(ls "$PKG"/transfer-*.sql)"
[ -x "$APPLY" ] && [ -f "$TRANSFER" ] || die "Paket unvollständig."

if [ -z "$TEMPLATE" ]; then
  TEMPLATE="dispo_initial_clone_negtemplate"
  assert_clone_db_name "$TEMPLATE"
  sql -e "DROP DATABASE IF EXISTS \`$TEMPLATE\`; CREATE DATABASE \`$TEMPLATE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  "$MYSQLDUMP_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" --single-transaction --skip-routines --triggers --no-tablespaces \
    "$BASE" | "$MYSQL_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" "$TEMPLATE"
  adm="$(sql_db "$TEMPLATE" -e "SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")"
  if [ "$adm" = "0" ]; then
    sql_db "$TEMPLATE" -e "INSERT INTO users (name,email,password,role,is_active,created_at,updated_at) VALUES ('Neg Admin','neg-admin@example.com','x','admin',1,NOW(),NOW())"
  fi
  for empty in calculations dispo_orders calculation_positions dispo_order_positions standard_offers standard_offer_versions budget_proposals spot_classic_plan_rows configuration_snapshots; do
    table_exists "$TEMPLATE" "$empty" || continue
    sql_db "$TEMPLATE" -e "DELETE FROM \`$empty\`"
  done
fi
info "Zielvorlage=$TEMPLATE"

PASS=0
FAIL=0

# Vollständiger Preserve-Fingerprint (CHECKSUM aller Strip/Preserve-Tabellen, kein Content-Leak)
fingerprint_preserve_full() {
  preserve_state_fingerprint "$1" "$CRM"
}

clone_target() {
  local db="dispo_initial_clone_neg$(date +%s | tail -c 5)${RANDOM}"
  assert_clone_db_name "$db"
  sql -e "CREATE DATABASE \`$db\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  "$MYSQLDUMP_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" --single-transaction --skip-routines --triggers --no-tablespaces \
    "$TEMPLATE" | "$MYSQL_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" "$db"
  echo "$db"
}

rehash_apply() {
  local apply_bin="$1" transfer_file="$2"
  local new_hash
  new_hash="$(shasum -a 256 "$transfer_file" | awk '{print $1}')"
  sed -i.bak -E "s/EXPECTED_HASH=\"[a-f0-9]+\"/EXPECTED_HASH=\"${new_hash}\"/" "$apply_bin"
  rm -f "${apply_bin}.bak"
}

finish_case() {
  local name="$1" db="$2" before="$3" rc="$4"
  local after
  after="$(fingerprint_preserve_full "$db")"
  if [ "$rc" -ne 0 ] && [ "$before" = "$after" ]; then
    echo "  PASS  $name (rc=$rc, Preserve-Fingerprint unverändert)"
    PASS=$((PASS + 1))
  else
    echo "  FAIL  $name (rc=$rc before=$before after=$after)"
    echo "        stderr: $(head -c 300 "$TMP/$name.err" 2>/dev/null | tr '\n' ' ')"
    FAIL=$((FAIL + 1))
  fi
  sql -e "DROP DATABASE IF EXISTS \`$db\`;"
}

prepare_work() {
  local name="$1"
  local work="$TMP/case-$name"
  rm -rf "$work"; mkdir -p "$work"
  cp -a "$PKG"/. "$work"/
  CASE_APPLY="$work/apply-transfer.sh"
  CASE_TRANSFER="$(ls "$work"/transfer-*.sql)"
}

# --- Cases ---

info "CASE 01_sql_error_after_exchange"
DB="$(clone_target)"; BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "01"
python3 - "$CASE_TRANSFER" <<'PY'
import pathlib,sys
p=pathlib.Path(sys.argv[1])
t=p.read_text()
needle="DELETE FROM `inventories`;"
if needle not in t: raise SystemExit('inventories delete missing')
t=t.replace(needle, needle+"\nSELECT `ABORT_FORCED_SQL_ERROR`;", 1)
p.write_text(t)
PY
rehash_apply "$CASE_APPLY" "$CASE_TRANSFER"
set +e; "$CASE_APPLY" "$DB" >"$TMP/01.out" 2>"$TMP/01.err"; RC=$?; set -e
finish_case "01_sql_error_after_exchange" "$DB" "$BEFORE" "$RC"

info "CASE 02_missing_required_record"
DB="$(clone_target)"; BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "02"
python3 - "$CASE_TRANSFER" <<'PY'
import pathlib,re,sys
p=pathlib.Path(sys.argv[1]); t=p.read_text()
# safe-name endet wegen tr-Newline mit trailing _
t2,n=re.subn(r'(IF\(@__cnt_social_service_types_=)(\d+)', lambda m: f"{m.group(1)}{int(m.group(2))+1}", t, count=1)
if n!=1: raise SystemExit('rowcount gate not found')
p.write_text(t2)
PY
rehash_apply "$CASE_APPLY" "$CASE_TRANSFER"
set +e; "$CASE_APPLY" "$DB" >"$TMP/02.out" 2>"$TMP/02.err"; RC=$?; set -e
finish_case "02_missing_required_record" "$DB" "$BEFORE" "$RC"

info "CASE 03_orphan_fk"
DB="$(clone_target)"; BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "03"
python3 - "$CASE_TRANSFER" <<'PY'
import pathlib,sys
p=pathlib.Path(sys.argv[1]); t=p.read_text()
inj="SET FOREIGN_KEY_CHECKS=1;\nUPDATE inventory_medium_rules SET inventory_id=999999 WHERE id=(SELECT id FROM (SELECT id FROM inventory_medium_rules LIMIT 1) x);"
if "SET FOREIGN_KEY_CHECKS=1;" not in t: raise SystemExit('fk=1 missing')
t=t.replace("SET FOREIGN_KEY_CHECKS=1;", inj, 1)
p.write_text(t)
PY
rehash_apply "$CASE_APPLY" "$CASE_TRANSFER"
set +e; "$CASE_APPLY" "$DB" >"$TMP/03.out" 2>"$TMP/03.err"; RC=$?; set -e
finish_case "03_orphan_fk" "$DB" "$BEFORE" "$RC"

info "CASE 04_bad_user_crm_mapping"
DB="$(clone_target)"; BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "04"
python3 - "$CASE_TRANSFER" <<'PY'
import pathlib,sys
p=pathlib.Path(sys.argv[1]); t=p.read_text()
if "INSERT INTO `price_list_imports`" in t:
    inj="SET FOREIGN_KEY_CHECKS=1;\nUPDATE price_list_imports SET user_id=999999 WHERE user_id IS NOT NULL LIMIT 1;"
else:
    inj="SET FOREIGN_KEY_CHECKS=1;\nUPDATE crm_accounts SET merged_into_account_id=999999 WHERE id=(SELECT id FROM (SELECT id FROM crm_accounts LIMIT 1) x);"
t=t.replace("SET FOREIGN_KEY_CHECKS=1;", inj, 1)
p.write_text(t)
PY
rehash_apply "$CASE_APPLY" "$CASE_TRANSFER"
set +e; "$CASE_APPLY" "$DB" >"$TMP/04.out" 2>"$TMP/04.err"; RC=$?; set -e
finish_case "04_bad_user_crm_mapping" "$DB" "$BEFORE" "$RC"

info "CASE 05_unexpected_protected_reference"
DB="$(clone_target)"
sql_db "$DB" -e "SET FOREIGN_KEY_CHECKS=0; INSERT INTO configuration_snapshots (field_set_id, field_set_version_id, source, format_version, context_advertising_medium_id, created_at) VALUES (1, 1, 'neg-test', 1, 999999, NOW()); SET FOREIGN_KEY_CHECKS=1;"
BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "05"
set +e; "$CASE_APPLY" "$DB" >"$TMP/05.out" 2>"$TMP/05.err"; RC=$?; set -e
finish_case "05_unexpected_protected_reference" "$DB" "$BEFORE" "$RC"

info "CASE 06_changed_target_inventory"
# Drift: bestehendes Ziel-Inventar ändern (Schema unverändert, Bewegungsdaten leer),
# Apply an zuvor verifizierten Baseline-SHA binden → fail-closed vor Datenänderung.
DB="$(clone_target)"
inv_n="$(sql_db "$DB" -e "SELECT COUNT(*) FROM inventories")"
[ "$inv_n" -ge 1 ] || die "CASE 06: inventories leer – Drift-Simulation nicht möglich."
BASELINE="$("$PKG/compute-target-preflight-fp.sh" "$DB")"
sql_db "$DB" -e "UPDATE inventories SET name=CONCAT(name,'__NEG_DRIFT'), updated_at=NOW() WHERE id=(SELECT id FROM (SELECT id FROM inventories ORDER BY id LIMIT 1) x)"
BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "06"
export CUTOVER_TARGET_BASELINE_SHA="$BASELINE"
set +e; "$CASE_APPLY" "$DB" >"$TMP/06.out" 2>"$TMP/06.err"; RC=$?; set -e
unset CUTOVER_TARGET_BASELINE_SHA
if ! grep -q "Ziel-Drift" "$TMP/06.out" "$TMP/06.err" 2>/dev/null; then
  echo "  WARN  06: erwartetes 'Ziel-Drift' in Apply-Ausgabe nicht gefunden"
fi
finish_case "06_changed_target_inventory" "$DB" "$BEFORE" "$RC"

info "CASE 07_wrong_database"
before_core="$(fingerprint_preserve_full dispo_mat_core 2>/dev/null || echo unavailable)"
set +e
"$APPLY" dispo_mat_core >"$TMP/07a.out" 2>"$TMP/07a.err"; rc1=$?
"$APPLY" spn26jz7_dispo_staging >"$TMP/07b.out" 2>"$TMP/07b.err"; rc2=$?
set -e
after_core="$(fingerprint_preserve_full dispo_mat_core 2>/dev/null || echo unavailable)"
if [ "$rc1" -ne 0 ] && [ "$rc2" -ne 0 ] && [ "$before_core" = "$after_core" ]; then
  echo "  PASS  07_wrong_database (mat_core rc=$rc1 staging rc=$rc2)"
  PASS=$((PASS + 1))
else
  echo "  FAIL  07_wrong_database (mat_core rc=$rc1 staging rc=$rc2)"
  FAIL=$((FAIL + 1))
fi

info "CASE 08_incomplete_table"
DB="$(clone_target)"
sql_db "$DB" -e "SET FOREIGN_KEY_CHECKS=0; DROP TABLE IF EXISTS social_service_types; SET FOREIGN_KEY_CHECKS=1;"
BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "08"
set +e; "$CASE_APPLY" "$DB" >"$TMP/08.out" 2>"$TMP/08.err"; RC=$?; set -e
finish_case "08_incomplete_table" "$DB" "$BEFORE" "$RC"

info "CASE 09_mismatched_migration"
DB="$(clone_target)"
# migrations hat oft keine id-Spalte chronologisch – letzte Migration per Name entfernen
sql_db "$DB" -e "DELETE FROM migrations WHERE migration=(SELECT m FROM (SELECT migration AS m FROM migrations ORDER BY migration DESC LIMIT 1) x)"
BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "09"
set +e; "$CASE_APPLY" "$DB" >"$TMP/09.out" 2>"$TMP/09.err"; RC=$?; set -e
finish_case "09_mismatched_migration" "$DB" "$BEFORE" "$RC"

info "CASE 10_invalid_package_hash"
DB="$(clone_target)"; BEFORE="$(fingerprint_preserve_full "$DB")"
prepare_work "10"
echo "-- hash-tamper" >> "$CASE_TRANSFER"
set +e; "$CASE_APPLY" "$DB" >"$TMP/10.out" 2>"$TMP/10.err"; RC=$?; set -e
finish_case "10_invalid_package_hash" "$DB" "$BEFORE" "$RC"

echo
info "Negativtests PASS=$PASS FAIL=$FAIL (erwartet PASS=10)"
[ "$FAIL" -eq 0 ] && [ "$PASS" -eq 10 ] || exit 1
