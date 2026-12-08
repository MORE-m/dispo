#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Schritt 05: erzeugt die Cutover-Artefakte (NUR Dateien, KEIN Kontakt zu Staging):
#   transfer-<ts>.sql        Transaktion: DELETE (Transfersatz) + INSERT-Daten aus bereinigtem Clone
#   preconditions-staging.sql   reine SELECTs – vor Cutover auf Staging auszuführen (Operator, mit PO-GO)
#   postchecks-staging.sql      reine SELECTs – nach Cutover
#   SHA256SUMS                  Prüfsummen
# Voraussetzung: 04-verify-clone.sh PASS für die Clone-DB.
#
# Aufruf:
#   05-build-cutover-sql.sh --clone-db dispo_initial_clone_20261208a --crm=exclude --out ~/dispo-local-backups/p4-initial-clone-20261208/cutover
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
    -h|--help) sed -n '2,12p' "$0"; exit 0 ;;
    *) die "Unbekannte Option: $1" ;;
  esac
done
[ -n "$CLONE" ] && [ -n "$OUT" ] || die "--clone-db und --out sind Pflicht."
assert_local_host
assert_clone_db_name "$CLONE"
assert_crm_mode "$CRM"
db_exists "$CLONE" || die "Clone '$CLONE' nicht vorhanden."
case "$OUT" in "$PWD"/*|./*|*/dispo-main/*) die "--out muss außerhalb des Repos liegen (Dumps enthalten Fachdaten/CRM, nie committen).";; esac

SELF_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
info "Gate: 04-verify-clone.sh muss PASS sein ..."
"$SELF_DIR/04-verify-clone.sh" --db "$CLONE" --crm="$CRM" > /dev/null || die "Verifikation FAIL – kein Cutover-Artefakt."

mkdir -p "$OUT"
TS="$(date -u +%Y%m%dT%H%M%SZ)"
TRANSFER_TABLES="$(initial_clone_transfer_tables "$CRM")"
TFILE="$OUT/transfer-${TS}.sql"

{
  echo "-- WP-P4-INITIAL-CLONE Transfersatz · erzeugt $TS · Clone=$CLONE · crm=$CRM"
  echo "-- NICHT ausführen ohne PO-GO + frisches Backup A + bestandene preconditions-staging.sql"
  echo "SET NAMES utf8mb4;"
  echo "SET FOREIGN_KEY_CHECKS=0;"
  echo "SET UNIQUE_CHECKS=1;"
  echo "START TRANSACTION;"
  if [ "$CRM" = "include" ]; then
    for t in "${INITIAL_CLONE_T_CRM[@]}"; do echo "DELETE FROM \`$t\`;"; done
  fi
  for t in "${INITIAL_CLONE_T_CONFIG_DELETE_ORDER[@]}"; do echo "DELETE FROM \`$t\`;"; done
} > "$TFILE"

# Datenteil (nur Daten, keine DDL, keine Trigger, keine Locks)
# shellcheck disable=SC2046
"$MYSQLDUMP_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" \
  --single-transaction --no-create-info --skip-triggers --skip-add-locks --skip-disable-keys \
  --complete-insert --no-tablespaces --skip-comments --default-character-set=utf8mb4 \
  "$CLONE" $(echo "$TRANSFER_TABLES" | tr '\n' ' ') >> "$TFILE"

{
  echo "COMMIT;"
  echo "SET FOREIGN_KEY_CHECKS=1;"
} >> "$TFILE"

# --- Preconditions (read-only SELECTs für Staging) ---
PFILE="$OUT/preconditions-staging.sql"
{
  echo "-- Read-only. Erwartung: jede Zeile 'expect' = 0 (außer ausgewiesene Ausnahmen)."
  echo "SELECT DATABASE() AS target_db; -- MUSS spn26jz7_dispo_staging sein"
  for t in calculations dispo_orders calculation_positions dispo_order_positions standard_offers standard_offer_versions budget_proposals spot_classic_plan_rows; do
    echo "SELECT '$t' AS tabelle, COUNT(*) AS ist, 0 AS expect FROM \`$t\`;"
  done
  echo "SELECT 'configuration_snapshots (Bestand 1 darf vor Cutover mit eigenem GO gelöscht werden)' AS tabelle, COUNT(*) AS ist FROM configuration_snapshots;"
  echo "SELECT 'users aktiv Admin' AS tabelle, COUNT(*) AS ist FROM users WHERE role='admin' AND is_active=1;"
  echo "SELECT 'migrations' AS tabelle, COUNT(*) AS ist, 80 AS expect FROM migrations;"
  echo "SELECT 'crm_accounts (Ist vor Cutover; Staging-CRM-ID-Raum)' AS tabelle, COUNT(*) AS ist, MIN(id) AS min_id, MAX(id) AS max_id FROM crm_accounts;"
} > "$PFILE"

# --- Postchecks (read-only) ---
QFILE="$OUT/postchecks-staging.sql"
{
  echo "-- Read-only. Soll-Werte siehe 06-soll-ist-checkliste.md"
  while read -r t; do
    [ -n "$t" ] || continue
    echo "SELECT '$t' AS tabelle, COUNT(*) AS ist, $(count_rows "$CLONE" "$t") AS soll_clone FROM \`$t\`;"
  done <<< "$TRANSFER_TABLES"
  for t in users calculations dispo_orders notification_outbox; do echo "SELECT '$t' AS tabelle, COUNT(*) AS ist FROM \`$t\`;"; done
} > "$QFILE"

( cd "$OUT" && shasum -a 256 "transfer-${TS}.sql" preconditions-staging.sql postchecks-staging.sql > SHA256SUMS )
info "Artefakte in $OUT:"; ls -l "$OUT"
info "Transfersatz-Tabellen: $(echo "$TRANSFER_TABLES" | tr '\n' ' ')"
info "Kein Kontakt zu Staging. Nächster Schritt laut 04-cutover-runbook.md (mit PO-GO)."
