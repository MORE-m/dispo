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

MIG_COUNT="$(count_rows "$CLONE" migrations)"
MIG_SHA="$(schema_fingerprint_migrations_sha "$CLONE")"
TAB_SHA="$(schema_fingerprint_tables_sha "$CLONE")"
COL_SHA="$(schema_fingerprint_columns_sha "$CLONE")"
IDX_SHA="$(schema_fingerprint_indexes_sha "$CLONE")"
FK_SHA="$(schema_fingerprint_fks_sha "$CLONE")"
NON_INNODB="$(schema_non_innodb_count "$CLONE")"
[ "$NON_INNODB" = "0" ] || die "Clone enthält nicht-transaktionsfähige Tabellen (engine<>InnoDB): $NON_INNODB"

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
  # C3: Ziel-Preconditions verbindlich VOR erstem DELETE
  echo "-- === Precondition gates (STOP before data change) ==="
  echo "SET @__pc_db := DATABASE();"
  echo "SET @__abort_sql := IF(@__pc_db IS NOT NULL AND @__pc_db <> '', 'DO 0', 'SIGNAL SQLSTATE ''45000'' SET MESSAGE_TEXT=''ABORT_TARGET_IDENTITY_MISSING''');"
  echo "PREPARE __abort_stmt FROM @__abort_sql; EXECUTE __abort_stmt; DEALLOCATE PREPARE __abort_stmt;"
  for t in calculations dispo_orders calculation_positions dispo_order_positions standard_offers standard_offer_versions budget_proposals spot_classic_plan_rows configuration_snapshots; do
    safe="$(echo "$t" | tr -c 'A-Za-z0-9_' '_')"
    echo "SET @__pc_${safe} := (SELECT COUNT(*) FROM \`$t\`);"
    sql_abort_unless_zero "@__pc_${safe}" "ABORT_PRECONDITION_NONEMPTY_${safe}"
  done
  echo "SET @__pc_admin := (SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1);"
  echo "SET @__abort_sql := IF(@__pc_admin >= 1, 'DO 0', 'SIGNAL SQLSTATE ''45000'' SET MESSAGE_TEXT=''ABORT_PRECONDITION_NO_ACTIVE_ADMIN''');"
  echo "PREPARE __abort_stmt FROM @__abort_sql; EXECUTE __abort_stmt; DEALLOCATE PREPARE __abort_stmt;"
  echo "SET @__pc_mig := (SELECT COUNT(*) FROM migrations);"
  sql_abort_unless_eq "@__pc_mig" "${MIG_COUNT}" "ABORT_PRECONDITION_MIGRATION_COUNT"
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
    sql_abort_unless_eq "@__cnt_${safe}" "${soll}" "ABORT_ROWCOUNT_MISMATCH_${safe}"
  done <<< "$EXISTING_TRANSFER"
  # Orphans inkl. Referenzen aus PRESERVE/STRIP-Tabellen in ersetzte Tabellen (einspaltig)
  while IFS=$'\t' read -r tbl col rtbl rcol; do
    [ -n "$tbl" ] || continue
    safe="$(echo "${tbl}_${col}" | tr -c 'A-Za-z0-9_' '_')"
    echo "SET @__orph_${safe} := (SELECT COUNT(*) FROM \`$tbl\` c LEFT JOIN \`$rtbl\` p ON c.\`$col\` = p.\`$rcol\` WHERE c.\`$col\` IS NOT NULL AND p.\`$rcol\` IS NULL);"
    sql_abort_unless_zero "@__orph_${safe}" "ABORT_ORPHAN_${safe}"
  done < <(sql -e "SELECT k.table_name, k.column_name, k.referenced_table_name, k.referenced_column_name FROM information_schema.key_column_usage k WHERE k.table_schema='${CLONE}' AND k.referenced_table_name IS NOT NULL AND k.table_name<>'${MARKER_TABLE}' AND (SELECT COUNT(*) FROM information_schema.key_column_usage k2 WHERE k2.constraint_schema=k.constraint_schema AND k2.table_name=k.table_name AND k2.constraint_name=k.constraint_name)=1")
  # C4: zusammengesetzte FKs vollständig prüfen (fail-closed bei >2 Spalten)
  emit_composite_fk_orphan_gates "$CLONE"
  echo "COMMIT;"
  echo "SET AUTOCOMMIT=1;"
} > "$TFILE"

# Schema-Fingerprint (kein hartes Soll „80“; Marker ausgeschlossen)
FP="$OUT/schema-fingerprint.txt"
{
  echo "clone_db=$CLONE"
  echo "generated_at=$TS"
  echo "crm_mode=$CRM"
  echo "migration_count=${MIG_COUNT}"
  echo "migrations_sha256=${MIG_SHA}"
  echo "tables_sha256=${TAB_SHA}"
  echo "columns_sha256=${COL_SHA}"
  echo "indexes_sha256=${IDX_SHA}"
  echo "fks_sha256=${FK_SHA}"
  echo "non_innodb_count=${NON_INNODB}"
} > "$FP"

PKG_HASH="$(shasum -a 256 "$TFILE" | awk '{print $1}')"

# Tabellenlisten für Preflight (kein Content-Leak; nur CHECKSUM+Counts)
initial_clone_strip_tables "$CRM" > "$OUT/preserve-tables.txt"
initial_clone_transfer_tables "$CRM" > "$OUT/transfer-tables.txt"

# Preflight-Hilfsskript: deterministischer Ziel-Ausgangsstand
PREFLIGHT="$OUT/compute-target-preflight-fp.sh"
cat > "$PREFLIGHT" <<'PREOF'
#!/usr/bin/env bash
# Deterministischer Ziel-Fingerprint (CHECKSUM TABLE + row counts). Keine Zellinhalte.
# Usage: compute-target-preflight-fp.sh <db> [--preserve-only]
set -euo pipefail
DB="${1:-}"; MODE="${2:-}"
[ -n "$DB" ] || { echo "Usage: $0 <db> [--preserve-only]" >&2; exit 2; }
SELF="$(cd "$(dirname "$0")" && pwd)"
MYSQL_BIN="${MYSQL_BIN:-mysql}"
if [ -x /Applications/XAMPP/xamppfiles/bin/mysql ]; then MYSQL_BIN="/Applications/XAMPP/xamppfiles/bin/mysql"; fi
q() { "$MYSQL_BIN" -h"${MYSQL_HOST:-127.0.0.1}" -P"${MYSQL_PORT:-3306}" -u"${MYSQL_USER:-root}" -N -B "$@"; }
CRM_MODE="$(cat "$SELF/crm-mode.txt" 2>/dev/null || echo exclude)"
{
  echo "crm_mode=$CRM_MODE"
  echo "mig=$(q "$DB" -e "SELECT migration FROM migrations ORDER BY migration" | shasum -a 256 | awk '{print $1}')"
  while read -r t; do
    [ -n "$t" ] || continue
    q -e "SELECT 1 FROM information_schema.tables WHERE table_schema='$DB' AND table_name='$t' LIMIT 1" | grep -q 1 || continue
    q -e "CHECKSUM TABLE \`$DB\`.\`$t\`"
    echo "rows:$t=$(q "$DB" -e "SELECT COUNT(*) FROM \`$t\`")"
  done < "$SELF/preserve-tables.txt"
  if [ "$MODE" != "--preserve-only" ]; then
    while read -r t; do
      [ -n "$t" ] || continue
      q -e "SELECT 1 FROM information_schema.tables WHERE table_schema='$DB' AND table_name='$t' LIMIT 1" | grep -q 1 || continue
      q -e "CHECKSUM TABLE \`$DB\`.\`$t\`"
      echo "xfer_rows:$t=$(q "$DB" -e "SELECT COUNT(*) FROM \`$t\`")"
    done < "$SELF/transfer-tables.txt"
  fi
} | shasum -a 256 | awk '{print $1}'
PREOF
chmod +x "$PREFLIGHT"
echo "$CRM" > "$OUT/crm-mode.txt"

# Apply-Wrapper (operativ nur mit PO-GO; hier nur Artefakt)
APPLY="$OUT/apply-transfer.sh"
cat > "$APPLY" <<EOF
#!/usr/bin/env bash
# Apply-Wrapper – isolierte Generalprobe vs. operativer Staging-Cutover klar getrennt.
# Default: NUR dispo_initial_clone_* (Dress-Rehearsal).
# Staging: CUTOVER_ALLOW_STAGING=1 + CUTOVER_CONFIRM_TARGET + CUTOVER_TARGET_BASELINE_SHA.
set -euo pipefail
TARGET="\${1:-}"
EXPECTED_HASH="${PKG_HASH}"
EXPECTED_MIG_COUNT="${MIG_COUNT}"
EXPECTED_MIG_SHA="${MIG_SHA}"
EXPECTED_TAB_SHA="${TAB_SHA}"
EXPECTED_COL_SHA="${COL_SHA}"
EXPECTED_IDX_SHA="${IDX_SHA}"
EXPECTED_FK_SHA="${FK_SHA}"
MARKER_TABLE="${MARKER_TABLE}"
CRM_MODE="${CRM}"
SELF="\$(cd "\$(dirname "\$0")" && pwd)"
TRANSFER_SQL="\$SELF/transfer-${TS}.sql"
PREFLIGHT_BIN="\$SELF/compute-target-preflight-fp.sh"
MYSQL_BIN="\${MYSQL_BIN:-mysql}"
if [ -x /Applications/XAMPP/xamppfiles/bin/mysql ]; then MYSQL_BIN="/Applications/XAMPP/xamppfiles/bin/mysql"; fi
MYSQL_HOST="\${MYSQL_HOST:-127.0.0.1}"
MYSQL_PORT="\${MYSQL_PORT:-3306}"
MYSQL_USER="\${MYSQL_USER:-root}"
q() { "\$MYSQL_BIN" -h"\$MYSQL_HOST" -P"\$MYSQL_PORT" -u"\$MYSQL_USER" -N -B "\$@"; }
[ -n "\$TARGET" ] || { echo "Usage: \$0 <target_db>"; exit 2; }
REQUIRE_BASELINE=0
case "\$TARGET" in
  dispo_mat_core|dispo|dispo_test|mysql|information_schema|performance_schema|sys)
    echo "ABBRUCH: geschützte DB '\$TARGET'"; exit 2 ;;
  spn26jz7_dispo_staging)
    if [ "\${CUTOVER_ALLOW_STAGING:-}" != "1" ] || [ "\${CUTOVER_CONFIRM_TARGET:-}" != "\$TARGET" ]; then
      echo "ABBRUCH: echte Staging-DB '\$TARGET' im Generalprobe-Modus gesperrt."
      echo "         Operativer Cutover nur mit CUTOVER_ALLOW_STAGING=1 und CUTOVER_CONFIRM_TARGET=\$TARGET."
      exit 2
    fi
    REQUIRE_BASELINE=1
    echo "OPERATIV: Staging-Apply explizit freigegeben (CUTOVER_ALLOW_STAGING=1, Confirm ok)."
    ;;
  spn26jz7_*|*prod*|*produktion*|*staging*)
    echo "ABBRUCH: DB '\$TARGET' sieht nach Staging/Produktion aus und ist hier nicht freigegeben."; exit 2 ;;
  dispo_initial_clone_*)
    ;; # isolierte Generalprobe erlaubt; Baseline optional, falls gesetzt Pflicht
  *)
    echo "ABBRUCH: unerwarteter Zielname '\$TARGET'"; exit 2 ;;
esac
ACTUAL="\$(shasum -a 256 "\$TRANSFER_SQL" | awk '{print \$1}')"
[ "\$ACTUAL" = "\$EXPECTED_HASH" ] || { echo "ABBRUCH: Paket-Hash mismatch Soll=\$EXPECTED_HASH Ist=\$ACTUAL"; exit 2; }

# Ziel-Ausgangsstand / Drift-Gate (Preserve+Transfer-Checksums)
CURRENT_BASELINE="\$("\$PREFLIGHT_BIN" "\$TARGET")"
if [ "\$REQUIRE_BASELINE" -eq 1 ]; then
  [ -n "\${CUTOVER_TARGET_BASELINE_SHA:-}" ] || { echo "ABBRUCH: CUTOVER_TARGET_BASELINE_SHA fehlt (operativer Cutover an verifizierten Zielstand binden)."; exit 2; }
fi
if [ -n "\${CUTOVER_TARGET_BASELINE_SHA:-}" ]; then
  [ "\$CURRENT_BASELINE" = "\$CUTOVER_TARGET_BASELINE_SHA" ] || {
    echo "ABBRUCH: Ziel-Drift – Preflight-Fingerprint weicht ab."
    echo "         Soll=\$CUTOVER_TARGET_BASELINE_SHA"
    echo "         Ist=\$CURRENT_BASELINE"
    exit 2
  }
  echo "Ziel-Baseline OK (\$CURRENT_BASELINE)."
fi
# Preserve-only vor Apply (Bestandsschutz-Nachweis nach Apply)
PRESERVE_BEFORE="\$("\$PREFLIGHT_BIN" "\$TARGET" --preserve-only)"

# C2: Schema-Fingerprint gegen Ziel prüfen (vor Datenänderung)
IST_MIG_COUNT="\$(q "\$TARGET" -e "SELECT COUNT(*) FROM migrations")"
IST_MIG_SHA="\$(q "\$TARGET" -e "SELECT migration FROM migrations ORDER BY migration" | shasum -a 256 | awk '{print \$1}')"
IST_TAB_SHA="\$(q -e "SELECT table_name, engine, table_collation FROM information_schema.tables WHERE table_schema='\$TARGET' AND table_type='BASE TABLE' AND table_name<>'\$MARKER_TABLE' ORDER BY 1" | shasum -a 256 | awk '{print \$1}')"
IST_COL_SHA="\$(q -e "SELECT table_name, column_name, column_type, is_nullable, column_key, extra FROM information_schema.columns WHERE table_schema='\$TARGET' AND table_name<>'\$MARKER_TABLE' ORDER BY 1,2" | shasum -a 256 | awk '{print \$1}')"
IST_IDX_SHA="\$(q -e "SELECT table_name, index_name, non_unique, seq_in_index, column_name FROM information_schema.statistics WHERE table_schema='\$TARGET' AND table_name<>'\$MARKER_TABLE' ORDER BY 1,2,4" | shasum -a 256 | awk '{print \$1}')"
IST_FK_SHA="\$(q -e "SELECT table_name, column_name, referenced_table_name, referenced_column_name, constraint_name FROM information_schema.key_column_usage WHERE table_schema='\$TARGET' AND referenced_table_name IS NOT NULL AND table_name<>'\$MARKER_TABLE' ORDER BY 1,2,5" | shasum -a 256 | awk '{print \$1}')"
IST_NON_INNODB="\$(q -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='\$TARGET' AND table_type='BASE TABLE' AND table_name<>'\$MARKER_TABLE' AND UPPER(IFNULL(engine,''))<>'INNODB'")"
[ "\$IST_NON_INNODB" = "0" ] || { echo "ABBRUCH: Ziel hat nicht-transaktionsfähige Tabellen (engine<>InnoDB): \$IST_NON_INNODB"; exit 2; }
[ "\$IST_MIG_COUNT" = "\$EXPECTED_MIG_COUNT" ] || { echo "ABBRUCH: Migration-Count mismatch Soll=\$EXPECTED_MIG_COUNT Ist=\$IST_MIG_COUNT"; exit 2; }
[ "\$IST_MIG_SHA" = "\$EXPECTED_MIG_SHA" ] || { echo "ABBRUCH: Migrations-Fingerprint mismatch"; exit 2; }
[ "\$IST_TAB_SHA" = "\$EXPECTED_TAB_SHA" ] || { echo "ABBRUCH: Tables-Fingerprint mismatch"; exit 2; }
[ "\$IST_COL_SHA" = "\$EXPECTED_COL_SHA" ] || { echo "ABBRUCH: Columns-Fingerprint mismatch"; exit 2; }
[ "\$IST_IDX_SHA" = "\$EXPECTED_IDX_SHA" ] || { echo "ABBRUCH: Indexes-Fingerprint mismatch"; exit 2; }
[ "\$IST_FK_SHA" = "\$EXPECTED_FK_SHA" ] || { echo "ABBRUCH: FKs-Fingerprint mismatch"; exit 2; }

# C3: Ziel-Preconditions im Wrapper (zusätzlich zu SQL-Gates)
for t in calculations dispo_orders calculation_positions dispo_order_positions standard_offers standard_offer_versions budget_proposals spot_classic_plan_rows configuration_snapshots; do
  c="\$(q "\$TARGET" -e "SELECT COUNT(*) FROM \\\`\$t\\\`")"
  [ "\$c" = "0" ] || { echo "ABBRUCH: Precondition – \$t ist nicht leer (Ist=\$c)"; exit 2; }
done
admin_c="\$(q "\$TARGET" -e "SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")"
[ "\$admin_c" -ge 1 ] || { echo "ABBRUCH: Precondition – kein aktiver Admin"; exit 2; }

# Kein --force: SQL-Fehler stoppen und verhindern COMMIT
"\$MYSQL_BIN" -h"\$MYSQL_HOST" -P"\$MYSQL_PORT" -u"\$MYSQL_USER" --batch --show-warnings "\$TARGET" < "\$TRANSFER_SQL"

PRESERVE_AFTER="\$("\$PREFLIGHT_BIN" "\$TARGET" --preserve-only)"
[ "\$PRESERVE_BEFORE" = "\$PRESERVE_AFTER" ] || {
  echo "ABBRUCH: Preserve-Bestandsschutz verletzt nach Apply."
  echo "         before=\$PRESERVE_BEFORE after=\$PRESERVE_AFTER"
  exit 2
}
echo "Preserve-Bestandsschutz OK (\$PRESERVE_AFTER)."
echo "Apply OK target=\$TARGET package=\$EXPECTED_HASH crm=\$CRM_MODE"
EOF
chmod +x "$APPLY"

# Preconditions (read-only Report für Operator; harte Gates liegen im Apply-Vertrag)
PFILE="$OUT/preconditions-staging.sql"
{
  echo "-- Read-only Report. Harte Abbrüche liegen in apply-transfer.sh + transfer SQL."
  echo "SELECT DATABASE() AS target_db;"
  for t in calculations dispo_orders calculation_positions dispo_order_positions standard_offers standard_offer_versions budget_proposals spot_classic_plan_rows; do
    echo "SELECT '$t' AS tabelle, COUNT(*) AS ist, 0 AS expect FROM \`$t\`;"
  done
  echo "SELECT 'configuration_snapshots' AS tabelle, COUNT(*) AS ist, 0 AS expect FROM configuration_snapshots;"
  echo "SELECT 'users aktiv Admin' AS tabelle, COUNT(*) AS ist FROM users WHERE role='admin' AND is_active=1;"
  echo "SELECT 'migrations_count' AS tabelle, COUNT(*) AS ist, ${MIG_COUNT} AS expect FROM migrations;"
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
