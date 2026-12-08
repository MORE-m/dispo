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
  c="$(count_rows "$CLONE" "$t")"; total=$((total + c))
  printf '  STRIP %-48s %8s\n' "$t" "$c"
done <<< "$STRIP_TABLES"
echo "  Summe zu entfernender Zeilen (ohne CRM-Remap): $total"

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

# SQL zusammenbauen (eine Transaktion; FK-Checks nur in dieser Session aus wegen Zyklen)
SQL_FILE="$(mktemp -t initial-clone-cleanup)"
trap 'rm -f "$SQL_FILE"' EXIT
{
  echo "SET FOREIGN_KEY_CHECKS=0;"
  echo "START TRANSACTION;"
  if [ "$CRM" = "include" ]; then
    echo "DELETE FROM crm_account_versions WHERE crm_account_id IN (SELECT id FROM crm_accounts WHERE is_provisional=1);"
    echo "DELETE FROM crm_accounts WHERE is_provisional=1;"
    echo "UPDATE crm_account_versions SET created_by_id=NULL, crm_import_id=NULL;"
  fi
  while read -r t; do
    [ -n "$t" ] || continue
    echo "DELETE FROM \`$t\`;"
  done <<< "$STRIP_TABLES"
  echo "COMMIT;"
  echo "SET FOREIGN_KEY_CHECKS=1;"
} > "$SQL_FILE"

info "Führe Bereinigung auf $CLONE aus (eine Transaktion) ..."
sql_db "$CLONE" < "$SQL_FILE"

echo "== Ist nach Bereinigung (alle STRIP-Tabellen müssen 0 sein) =="
bad=0
while read -r t; do
  [ -n "$t" ] || continue
  c="$(count_rows "$CLONE" "$t")"
  if [ "$c" != "0" ]; then echo "  FEHLER $t = $c"; bad=1; fi
done <<< "$STRIP_TABLES"
[ "$bad" -eq 0 ] || die "Bereinigung unvollständig."
info "Bereinigung PASS. Nächster Schritt: 04-verify-clone.sh --db $CLONE --crm=$CRM"
