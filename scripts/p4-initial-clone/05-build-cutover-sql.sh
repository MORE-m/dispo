#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Schritt 05: erzeugt Cutover-Artefakte (NUR Dateien, KEIN Staging-Kontakt):
#   transfer-<ts>.sql           Transaktion: DELETE + INSERT + Integritätsgates + COMMIT
#   apply-transfer.sh           Wrapper: Ziel-DB-Gate, Hash-Bindung, kein --force, Abort on error
#   preconditions-staging.sql   reine SELECTs – vor Cutover (Operator, mit PO-GO)
#   postchecks-staging.sql      reine SELECTs – nach Cutover
#   schema-fingerprint.txt      Migrationsidentitäten + Tabellen/Spalten/Index/FK-Fingerprint
#   SHA256SUMS
#
# Voraussetzung: 04-verify-clone.sh PASS für die Clone-DB.
# Aufruf:
#   05-build-cutover-sql.sh --clone-db dispo_initial_clone_20261208a --crm=exclude --out ~/dispo-local-backups/p4-initial-clone/cutover
set -euo pipefail
# shellcheck source=lib.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib.sh"

CLONE=""; CRM=""; OUT=""
while [ $# -gt 0 ]; do
  case "$1" in
    --clone-db) CLONE="$2"; shift 2 ;;
    --crm=*) CRM="${1#--crm=}"; shift ;;
    --crm) CRM="$2"; shift 2 ;;
    --out) OUT="$2"; shift 2 ;;
    -h|--help) sed -n '2,14p' "$0"; exit 0 ;;
    *) die "Unbekannte Option: $1" ;;
  esac
done
[ -n "$CLONE" ] && [ -n "$OUT" ] || die "--clone-db und --out sind Pflicht."
assert_local_host
assert_clone_db_name "$CLONE"
assert_crm_mode "$CRM"
db_exists "$CLONE" || die "Clone '$CLONE' nicht vorhanden."
case "$OUT" in "$PWD"/*|./*|*/dispo-main/*|*/dispo-wt-*) die "--out muss außerhalb der Worktrees liegen (Dumps nie committen).";; esac

SELF_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
info "Gate: 04-verify-clone.sh muss PASS sein ..."
"$SELF_DIR/04-verify-clone.sh" --db "$CLONE" --crm="$CRM" > /dev/null || die "Verifikation FAIL – kein Cutover-Artefakt."

# Unklassifizierte Tabellen fail-closed
known="$(initial_clone_all_known_tables | sort -u)"
actual="$(sql -e "SELECT table_name FROM information_schema.tables WHERE table_schema='${CLONE}' AND table_type='BASE TABLE' AND table_name<>'${MARKER_TABLE}' ORDER BY 1" | sort -u)"
unknown="$(comm -13 <(echo "$known") <(echo "$actual") || true)"
[ -z "$unknown" ] || die "Unklassifizierte Tabellen: $(echo "$unknown" | tr '\n' ' ')"

mkdir -p "$OUT"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
TRANSFER_TABLES="$(initial_clone_transfer_tables "$CRM")"
EXISTING_TRANSFER=""
while read -r t; do
  [ -n "$t" ] || continue
  table_exists "$CLONE" "$t" || continue
  EXISTING_TRANSFER="${EXISTING_TRANSFER}${t}"$'\n'
done <<< "$TRANSFER_TABLES"
EXISTING_TRANSFER="$(echo "$EXISTING_TRANSFER" | sed '/^$/d')"
[ -n "$EXISTING_TRANSFER" ] || die "Keine Transfer-Tabellen im Clone vorhanden."

TFILE="$OUT/transfer-${TS}.sql"
DATA_TMP="$(mktemp -t initial-clone-data)"
trap 'rm -f "$DATA_TMP"' EXIT

# Datenteil: nur Daten, keine DDL, keine Trigger, keine Locks, keine SET FOREIGN_KEY / COMMIT aus Dump
# shellcheck disable=SC2046
"$MYSQLDUMP_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" \
  --single-transaction --no-create-info --skip-triggers --skip-add-locks --skip-disable-keys \
  --complete-insert --no-tablespaces --skip-comments --default-character-set=utf8mb4 \
  --skip-set-charset \
  "$CLONE" $(echo "$EXISTING_TRANSFER" | tr '\n' ' ') > "$DATA_TMP"

# Dump-Hygiene: verbotene Statements entfernen / abbrechen wenn vorhanden
if grep -Eiq '^\s*(COMMIT|ROLLBACK|START TRANSACTION|BEGIN|SET FOREIGN_KEY_CHECKS|SET UNIQUE_CHECKS|SET AUTOCOMMIT|CREATE |ALTER |DROP |TRUNCATE )' "$DATA_TMP"; then
  die "Dump enthält unerlaubte DDL/Transaktions-/FK-Statements – Abbruch."
fi

{
  echo "-- WP-P4-INITIAL-CLONE Transfersatz · erzeugt $TS · Clone=$CLONE · crm=$CRM"
  echo "-- NICHT ausführen ohne PO-GO + frisches Backup + bestandene preconditions."
  echo "-- Integritätsgates laufen VOR COMMIT; bei Fehler → ROLLBACK (Client ohne --force)."
  echo "SET NAMES utf8mb4;"
  echo "SET AUTOCOMMIT=0;"
  echo "SET UNIQUE_CHECKS=1;"
  # FK vorzugsweise an; bei DELETE-Reihenfolge-Zyklen kurz aus, dann wieder an + Orphan-Gates
  echo "SET FOREIGN_KEY_CHECKS=0;"
  echo "START TRANSACTION;"
  if [ "$CRM" = "include" ]; then
    for t in "${INITIAL_CLONE_T_CRM[@]}"; do
      table_exists "$CLONE" "$t" || continue
      echo "DELETE FROM \`$t\`;"
    done
  fi
  for t in "${INITIAL_CLONE_T_CONFIG_DELETE_ORDER[@]}"; do
    table_exists "$CLONE" "$t" || continue
    echo "DELETE FROM \`$t\`;"
  done
  # zusätzliche Transfer-Tabellen, die nicht in DELETE_ORDER stehen
  while read -r t; do
    [ -n "$t" ] || continue
    table_exists "$CLONE" "$t" || continue
    if ! printf '%s\n' "${INITIAL_CLONE_T_CONFIG_DELETE_ORDER[@]}" | grep -qx "$t"; then
      if [ "$CRM" = "include" ] && printf '%s\n' "${INITIAL_CLONE_T_CRM[@]}" | grep -qx "$t"; then
        continue
      fi
      echo "DELETE FROM \`$t\`;"
    fi
  done <<< "$EXISTING_TRANSFER"
  cat "$DATA_TMP"
  echo "SET FOREIGN_KEY_CHECKS=1;"
  # Soll-Zeilenzahlen aus Clone als Gate
  while read -r t; do
    [ -n "$t" ] || continue
    soll="$(count_rows "$CLONE" "$t")"
    safe="$(echo "$t" | tr -c 'A-Za-z0-9_' '_')"
    echo "SET @__cnt_${safe} := (SELECT COUNT(*) FROM \`$t\`);"
    echo "SET @__gate := IF(@__cnt_${safe}=${soll}, 1, (SELECT \`ABORT_ROWCOUNT_MISMATCH_${safe}\`));"
  done <<< "$EXISTING_TRANSFER"
  # Orphans inkl. Referenzen aus PRESERVE/STRIP-Tabellen in ersetzte Tabellen
  while IFS=$'\t' read -r tbl col rtbl rcol; do
    [ -n "$tbl" ] || continue
    safe="$(echo "${tbl}_${col}" | tr -c 'A-Za-z0-9_' '_')"
    echo "SET @__orph_${safe} := (SELECT COUNT(*) FROM \`$tbl\` c LEFT JOIN \`$rtbl\` p ON c.\`$col\` = p.\`$rcol\` WHERE c.\`$col\` IS NOT NULL AND p.\`$rcol\` IS NULL);"
    echo "SET @__gate := IF(@__orph_${safe}=0, 1, (SELECT \`ABORT_ORPHAN_${safe}\`));"
  done < <(sql -e "SELECT k.table_name, k.column_name, k.referenced_table_name, k.referenced_column_name FROM information_schema.key_column_usage k WHERE k.table_schema='${CLONE}' AND k.referenced_table_name IS NOT NULL AND (SELECT COUNT(*) FROM information_schema.key_column_usage k2 WHERE k2.constraint_schema=k.constraint_schema AND k2.table_name=k.table_name AND k2.constraint_name=k.constraint_name)=1")
  echo "COMMIT;"
  echo "SET AUTOCOMMIT=1;"
} > "$TFILE"

# Schema-Fingerprint (kein hartes Soll „80“)
FP="$OUT/schema-fingerprint.txt"
{
  echo "clone_db=$CLONE"
  echo "generated_at=$TS"
  echo "crm_mode=$CRM"
  echo "migration_count=$(count_rows "$CLONE" migrations)"
  echo "migrations_sha256=$(sql_db "$CLONE" -e "SELECT migration FROM migrations ORDER BY migration" | shasum -a 256 | awk '{print $1}')"
  echo "tables_sha256=$(sql -e "SELECT table_name, engine, table_collation FROM information_schema.tables WHERE table_schema='${CLONE}' AND table_type='BASE TABLE' ORDER BY 1" | shasum -a 256 | awk '{print $1}')"
  echo "columns_sha256=$(sql -e "SELECT table_name, column_name, column_type, is_nullable, column_key, extra FROM information_schema.columns WHERE table_schema='${CLONE}' ORDER BY 1,2" | shasum -a 256 | awk '{print $1}')"
  echo "indexes_sha256=$(sql -e "SELECT table_name, index_name, non_unique, seq_in_index, column_name FROM information_schema.statistics WHERE table_schema='${CLONE}' ORDER BY 1,2,4" | shasum -a 256 | awk '{print $1}')"
  echo "fks_sha256=$(sql -e "SELECT table_name, column_name, referenced_table_name, referenced_column_name, constraint_name FROM information_schema.key_column_usage WHERE table_schema='${CLONE}' AND referenced_table_name IS NOT NULL ORDER BY 1,2,5" | shasum -a 256 | awk '{print $1}')"
} > "$FP"

PKG_HASH="$(shasum -a 256 "$TFILE" | awk '{print $1}')"

# Apply-Wrapper (operativ nur mit PO-GO; hier nur Artefakt)
APPLY="$OUT/apply-transfer.sh"
cat > "$APPLY" <<EOF
#!/usr/bin/env bash
# Operativer Apply – NUR mit gesonderter Cutover-Freigabe. Verweigert geschützte DBs.
set -euo pipefail
TARGET="\${1:-}"
EXPECTED_HASH="${PKG_HASH}"
TRANSFER_SQL="\$(cd "\$(dirname "\$0")" && pwd)/transfer-${TS}.sql"
[ -n "\$TARGET" ] || { echo "Usage: \$0 <target_db>"; exit 2; }
case "\$TARGET" in
  dispo_mat_core|dispo|dispo_test|mysql|information_schema|performance_schema|sys)
    echo "ABBRUCH: geschützte DB '\$TARGET'"; exit 2 ;;
  spn26jz7_dispo_staging)
    echo "HINWEIS: echte Staging-DB – nur mit operativer Cutover-Freigabe fortfahren." ;;
  spn26jz7_*|*prod*|*produktion*)
    echo "ABBRUCH: DB '\$TARGET' sieht nach Staging/Produktion aus und ist hier nicht freigegeben."; exit 2 ;;
  dispo_initial_clone_*)
    ;; # isolierte Generalprobe erlaubt
  *)
    echo "ABBRUCH: unerwarteter Zielname '\$TARGET'"; exit 2 ;;
esac
ACTUAL="\$(shasum -a 256 "\$TRANSFER_SQL" | awk '{print \$1}')"
[ "\$ACTUAL" = "\$EXPECTED_HASH" ] || { echo "ABBRUCH: Paket-Hash mismatch Soll=\$EXPECTED_HASH Ist=\$ACTUAL"; exit 2; }
# Kein --force: SQL-Fehler stoppen und verhindern COMMIT
mysql -h"\${MYSQL_HOST:-127.0.0.1}" -P"\${MYSQL_PORT:-3306}" -u"\${MYSQL_USER:-root}" --batch --show-warnings "\$TARGET" < "\$TRANSFER_SQL"
EOF
chmod +x "$APPLY"

# Preconditions (kein hartes migrations=80)
PFILE="$OUT/preconditions-staging.sql"
{
  echo "-- Read-only. Vor Cutover auf dem Ziel ausführen."
  echo "SELECT DATABASE() AS target_db;"
  for t in calculations dispo_orders calculation_positions dispo_order_positions standard_offers standard_offer_versions budget_proposals spot_classic_plan_rows; do
    echo "SELECT '$t' AS tabelle, COUNT(*) AS ist, 0 AS expect FROM \`$t\`;"
  done
  echo "SELECT 'configuration_snapshots' AS tabelle, COUNT(*) AS ist FROM configuration_snapshots;"
  echo "SELECT 'users aktiv Admin' AS tabelle, COUNT(*) AS ist FROM users WHERE role='admin' AND is_active=1;"
  echo "SELECT 'migrations_count' AS tabelle, COUNT(*) AS ist FROM migrations;"
  echo "SELECT 'crm_accounts' AS tabelle, COUNT(*) AS ist, MIN(id) AS min_id, MAX(id) AS max_id FROM crm_accounts;"
} > "$PFILE"

QFILE="$OUT/postchecks-staging.sql"
{
  echo "-- Read-only. Soll-Werte aus bereinigtem Clone."
  while read -r t; do
    [ -n "$t" ] || continue
    echo "SELECT '$t' AS tabelle, COUNT(*) AS ist, $(count_rows "$CLONE" "$t") AS soll_clone FROM \`$t\`;"
  done <<< "$EXISTING_TRANSFER"
  for t in users calculations dispo_orders notification_outbox; do
    echo "SELECT '$t' AS tabelle, COUNT(*) AS ist FROM \`$t\`;"
  done
} > "$QFILE"

( cd "$OUT" && shasum -a 256 "transfer-${TS}.sql" apply-transfer.sh preconditions-staging.sql postchecks-staging.sql schema-fingerprint.txt > SHA256SUMS )
info "Artefakte in $OUT"
info "Paket-Hash transfer: $PKG_HASH"
info "Kein Kontakt zu Staging. Operativer Apply nur mit PO-GO."
