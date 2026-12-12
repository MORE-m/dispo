#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Schritt 03: Bereinigung der ISOLIERTEN Clone-DB (niemals dispo_mat_core, niemals Staging).
# Default = Dry-Run (zählt nur, was entfernt würde). --apply führt eine einzige Transaktion aus.
#
# Guards:
#   - Name muss ^dispo_initial_clone_…$ entsprechen, Host lokal
#   - Marker-Tabelle _initial_clone_marker muss existieren (von 02-create-isolated-clone.sh angelegt)
#   - --crm=include|exclude ist Pflicht (PO-Entscheidung D-02)
#   - Exit != 0 bei jeder Abweichung; keine DROP DATABASE/TABLE, kein TRUNCATE
#
# Aufruf:
#   03-cleanup-clone.sh --clone-db dispo_initial_clone_20261208a --crm=exclude
#   03-cleanup-clone.sh --clone-db dispo_initial_clone_20261208a --crm=exclude --apply
set -euo pipefail
# shellcheck source=lib.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib.sh"

CLONE=""; CRM=""; APPLY=0
while [ $# -gt 0 ]; do
  case "$1" in
    --clone-db) CLONE="$2"; shift 2 ;;
    --crm=*) CRM="${1#--crm=}"; shift ;;
    --crm) CRM="$2"; shift 2 ;;
    --apply) APPLY=1; shift ;;
    -h|--help) sed -n '2,15p' "$0"; exit 0 ;;
    *) die "Unbekannte Option: $1" ;;
  esac
done

[ -n "$CLONE" ] || die "--clone-db fehlt."
assert_local_host
assert_clone_db_name "$CLONE"
assert_crm_mode "$CRM"
db_exists "$CLONE" || die "Clone-DB '$CLONE' nicht vorhanden."
table_exists "$CLONE" "$MARKER_TABLE" || die "Marker-Tabelle fehlt – '$CLONE' wurde nicht von 02-create-isolated-clone.sh angelegt."
[ "$(sql_db "$CLONE" -e "SELECT source_db FROM \`$MARKER_TABLE\` LIMIT 1")" = "$SOURCE_DB_DEFAULT" ] || die "Marker-Quelle ungleich $SOURCE_DB_DEFAULT."

# C6: Quellprüfung VOR Bereinigung – fachliche Standardangebote dürfen nicht
# erst gelöscht und dann als „leer = OK“ nachgewiesen werden.
SELF_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
info "C6-Quellgate: 04-verify-clone.sh --mode=source gegen $SOURCE_DB_DEFAULT …"
"$SELF_DIR/04-verify-clone.sh" --db "$SOURCE_DB_DEFAULT" --mode=source --crm="$CRM" > /tmp/p4-source-verify-before-cleanup.log \
  || die "Quell-Verifikation FAIL – siehe /tmp/p4-source-verify-before-cleanup.log (Standardangebote/C6 vor STRIP prüfen)."
grep -n "C6 standard_offers" /tmp/p4-source-verify-before-cleanup.log || true

# Unklassifizierte Tabellen => STOP (neue Migration ohne Klassifikation)
known="$(initial_clone_all_known_tables | sort -u)"
actual="$(sql -e "SELECT table_name FROM information_schema.tables WHERE table_schema='${CLONE}' AND table_type='BASE TABLE' AND table_name<>'${MARKER_TABLE}' ORDER BY 1" | sort -u)"
unknown="$(comm -13 <(echo "$known") <(echo "$actual") || true)"
[ -z "$unknown" ] || die "Unklassifizierte Tabellen im Clone: $(echo "$unknown" | tr '\n' ' ') – erst tables.sh + Doku 01 ergänzen."

STRIP_TABLES="$(initial_clone_strip_tables "$CRM")"

info "Clone: $CLONE · CRM-Modus: $CRM · Modus: $([ "$APPLY" -eq 1 ] && echo APPLY || echo DRY-RUN)"
echo "== Plan: zu leerende Tabellen (Zeilen vorher) =="
total=0
while read -r t; do
  [ -n "$t" ] || continue
  table_exists "$CLONE" "$t" || { printf '  SKIP  %-48s (Tabelle fehlt – nach Feature-Migration erwarten)\n' "$t"; continue; }
  c="$(count_rows "$CLONE" "$t")"; total=$((total + c))
  printf '  STRIP %-48s %8s\n' "$t" "$c"
done <<< "$STRIP_TABLES"
echo "  Summe zu entfernender Zeilen (ohne CRM-Remap): $total"

# D-06: eindeutig als Testdatensatz identifizierte Social-Preislistenzeile 1.234 EUR
D06_MATCH=0
if table_exists "$CLONE" social_price_lists; then
  D06_MATCH="$(sql_db "$CLONE" -e "SELECT COUNT(*) FROM social_price_lists WHERE unit_price='1234.00' AND name LIKE '%Festpreeeis%'")"
  echo "  D-06 Social-Testpreis 1234 EUR / 'Festpreeeis': ${D06_MATCH} Zeile(n) zur Entfernung"
  if [ "$D06_MATCH" = "0" ]; then
    leftover="$(sql_db "$CLONE" -e "SELECT COUNT(*) FROM social_price_lists")"
    if [ "$leftover" != "0" ]; then
      die "D-06: social_price_lists enthält ${leftover} Zeile(n), aber keine eindeutige Testzeile 1234/Festpreeeis – Cutover-Schritt blockieren, nicht pauschal löschen."
    fi
  fi
fi

if [ "$CRM" = "include" ]; then
  prov="$(sql_db "$CLONE" -e "SELECT COUNT(*) FROM crm_accounts WHERE is_provisional=1")"
  echo "  CRM include: ${prov} provisorische Accounts (Testkandidaten, ohne SF-ID) werden samt Versionen entfernt"
  echo "  CRM include: crm_account_versions.created_by_id und crm_import_id werden auf NULL gesetzt (Staging-User-/Import-IDs unabhängig)"
else
  echo "  CRM exclude: crm_accounts/crm_account_versions/crm_shared_email_domains werden im Clone geleert; Staging-CRM bleibt unberührt (PRESERVE)"
fi
echo "  Unverändert im Clone (TRANSFER): $(initial_clone_transfer_tables "$CRM" | tr '\n' ' ')"

if [ "$APPLY" -ne 1 ]; then
  info "DRY-RUN – keine Änderung. Für Ausführung zusätzlich --apply."
  exit 0
fi

# Eine Client-Session / eine Transaktion: Strip + D-06 + Inline-Integritätsgates + COMMIT.
# Bei Fehler (SIGNAL 45000) bricht der Client ab → implizites ROLLBACK.
SQL_FILE="$(mktemp -t initial-clone-cleanup)"
trap 'rm -f "$SQL_FILE"' EXIT
{
  echo "SET NAMES utf8mb4;"
  echo "SET FOREIGN_KEY_CHECKS=0;"
  echo "START TRANSACTION;"
  if [ "$CRM" = "include" ]; then
    echo "DELETE FROM crm_account_versions WHERE crm_account_id IN (SELECT id FROM crm_accounts WHERE is_provisional=1);"
    echo "DELETE FROM crm_accounts WHERE is_provisional=1;"
    echo "UPDATE crm_account_versions SET created_by_id=NULL, crm_import_id=NULL;"
  fi
  while read -r t; do
    [ -n "$t" ] || continue
    table_exists "$CLONE" "$t" || continue
    echo "DELETE FROM \`$t\`;"
  done <<< "$STRIP_TABLES"
  if [ "$D06_MATCH" != "0" ]; then
    echo "DELETE FROM social_price_lists WHERE unit_price='1234.00' AND name LIKE '%Festpreeeis%';"
  fi
  echo "SET FOREIGN_KEY_CHECKS=1;"
  # STRIP muss leer sein
  while read -r t; do
    [ -n "$t" ] || continue
    table_exists "$CLONE" "$t" || continue
    echo "SET @__strip_${t} := (SELECT COUNT(*) FROM \`$t\`);"
    sql_abort_unless_zero "@__strip_${t}" "ABORT_STRIP_NOT_EMPTY_${t}"
  done <<< "$STRIP_TABLES"
  if table_exists "$CLONE" social_price_lists; then
    echo "SET @__d06 := (SELECT COUNT(*) FROM social_price_lists WHERE unit_price='1234.00' AND name LIKE '%Festpreeeis%');"
    sql_abort_unless_zero "@__d06" "ABORT_D06_TEST_ROW_REMAINS"
  fi
  # Orphans (einspaltige FKs) – inkl. Referenzen aus geschützten/STRIP-Tabellen in Transfer-Tabellen
  while IFS=$'\t' read -r tbl col rtbl rcol; do
    [ -n "$tbl" ] || continue
    table_exists "$CLONE" "$tbl" || continue
    table_exists "$CLONE" "$rtbl" || continue
    safe="$(echo "${tbl}_${col}" | tr -c 'A-Za-z0-9_' '_')"
    echo "SET @__orph_${safe} := (SELECT COUNT(*) FROM \`$tbl\` c LEFT JOIN \`$rtbl\` p ON c.\`$col\` = p.\`$rcol\` WHERE c.\`$col\` IS NOT NULL AND p.\`$rcol\` IS NULL);"
    sql_abort_unless_zero "@__orph_${safe}" "ABORT_ORPHAN_${safe}"
  done < <(sql -e "SELECT k.table_name, k.column_name, k.referenced_table_name, k.referenced_column_name FROM information_schema.key_column_usage k WHERE k.table_schema='${CLONE}' AND k.referenced_table_name IS NOT NULL AND (SELECT COUNT(*) FROM information_schema.key_column_usage k2 WHERE k2.constraint_schema=k.constraint_schema AND k2.table_name=k.table_name AND k2.constraint_name=k.constraint_name)=1")
  echo "COMMIT;"
} > "$SQL_FILE"

info "Führe Bereinigung auf $CLONE aus (Commit nur nach Integritätsgates) ..."
# --force verbieten: Fehler müssen abbrechen
if ! "$MYSQL_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" --show-warnings --batch "$CLONE" < "$SQL_FILE"; then
  die "Bereinigung FAIL – Transaktion nicht committed (Client-Fehler/Integritätsgate)."
fi
info "Bereinigung PASS. Nächster Schritt: 04-verify-clone.sh --db $CLONE --crm=$CRM"
