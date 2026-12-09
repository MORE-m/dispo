#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Schritt 01: rein lesende Inventur einer lokalen DB (Standard: dispo_mat_core).
# Nur SELECT/information_schema. Keine Änderung. Optional Vergleichs-DB (z. B. isolierte Staging-Restore-Probe).
#
# Aufruf:
#   scripts/p4-initial-clone/01-readonly-inventory.sh [--db dispo_mat_core] [--compare-db <lokale Staging-Restore-Probe>]
set -euo pipefail
# shellcheck source=lib.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib.sh"

DB="$SOURCE_DB_DEFAULT"; CMP=""
while [ $# -gt 0 ]; do
  case "$1" in
    --db) DB="$2"; shift 2 ;;
    --compare-db) CMP="$2"; shift 2 ;;
    -h|--help) sed -n '2,8p' "$0"; exit 0 ;;
    *) die "Unbekannte Option: $1" ;;
  esac
done

assert_local_host
db_exists "$DB" || die "DB '$DB' nicht vorhanden."
[ -z "$CMP" ] || { case "$CMP" in spn26jz7_*) die "Vergleichs-DB muss lokal sein (isolierte Restore-Probe), nicht Staging.";; esac; db_exists "$CMP" || die "DB '$CMP' nicht vorhanden."; }

info "Inventur (read-only) DB=$DB host=$MYSQL_HOST"

echo "== Klassifikationsabdeckung =="
known="$(initial_clone_all_known_tables | sort -u)"
actual="$(sql -e "SELECT table_name FROM information_schema.tables WHERE table_schema='${DB}' AND table_type='BASE TABLE' ORDER BY 1" | sort -u)"
unknown="$(comm -13 <(echo "$known") <(echo "$actual") || true)"
missing="$(comm -23 <(echo "$known") <(echo "$actual") || true)"
echo "Tabellen in DB: $(echo "$actual" | grep -c . || true) · klassifiziert: $(echo "$known" | grep -c . || true)"
if [ -n "$unknown" ]; then echo "UNKLASSIFIZIERT (STOP – tables.sh + Doku 01 ergänzen):"; echo "$unknown" | sed 's/^/  - /'; fi
if [ -n "$missing" ]; then echo "In Klassifikation, aber nicht in DB (Info):"; echo "$missing" | sed 's/^/  - /'; fi

echo
echo "== Zeilen je Tabelle (exakt) =="
printf '%-52s %10s %s\n' "tabelle" "zeilen" "${CMP:+vergleich($CMP)}"
while read -r t; do
  [ -n "$t" ] || continue
  a="$(count_rows "$DB" "$t")"
  if [ -n "$CMP" ] && table_exists "$CMP" "$t"; then b="$(count_rows "$CMP" "$t")"; else b=""; fi
  cls="STRIP"
  for x in "${INITIAL_CLONE_T_CONFIG[@]}"; do [ "$x" = "$t" ] && cls="TRANSFER"; done
  for x in "${INITIAL_CLONE_T_CRM[@]}"; do [ "$x" = "$t" ] && cls="TRANSFER_CRM(D-02)"; done
  for x in "${INITIAL_CLONE_KEEP[@]}"; do [ "$x" = "$t" ] && cls="KEEP"; done
  printf '%-52s %10s %-8s %s\n' "$t" "$a" "$b" "$cls"
done <<< "$actual"

echo
echo "== Kennzahlen =="
if table_exists "$DB" crm_accounts; then
  echo "crm_accounts total / provisional (Testkandidaten): $(sql_db "$DB" -e "SELECT COUNT(*), SUM(is_provisional=1) FROM crm_accounts" | tr '\t' ' / ')"
  echo "crm_account_versions mit created_by_id/crm_import_id NOT NULL: $(sql_db "$DB" -e "SELECT SUM(created_by_id IS NOT NULL), SUM(crm_import_id IS NOT NULL) FROM crm_account_versions" | tr '\t' ' / ')"
fi
for t in price_lists production_price_lists oa_tkp_price_lists; do
  table_exists "$DB" "$t" && echo "$t Status: $(sql_db "$DB" -e "SELECT status, COUNT(*) FROM \`$t\` GROUP BY status" | tr '\t\n' ': ' )"
done
table_exists "$DB" social_price_lists && echo "social_price_lists (Soll Transfer: 0): $(count_rows "$DB" social_price_lists)"
table_exists "$DB" migrations && echo "migrations: $(count_rows "$DB" migrations)"
if [ -n "$CMP" ]; then
  echo "Migrationsdifferenz lokal-only: $(sql -e "SELECT COUNT(*) FROM \`$DB\`.migrations WHERE migration NOT IN (SELECT migration FROM \`$CMP\`.migrations)")"
  echo "Migrationsdifferenz vergleich-only: $(sql -e "SELECT COUNT(*) FROM \`$CMP\`.migrations WHERE migration NOT IN (SELECT migration FROM \`$DB\`.migrations)")"
  echo "Schema-Spaltendifferenzen (Name/Typ/Nullable): $(sql -e "SELECT COUNT(*) FROM information_schema.columns a WHERE a.table_schema='${DB}' AND NOT EXISTS (SELECT 1 FROM information_schema.columns b WHERE b.table_schema='${CMP}' AND b.table_name=a.table_name AND b.column_name=a.column_name AND b.column_type=a.column_type AND b.is_nullable=a.is_nullable)")"
  if table_exists "$DB" crm_accounts && table_exists "$CMP" crm_accounts; then
    echo "CRM nur-Vergleich (SF-ID, ohne NULL): $(sql -e "SELECT COUNT(*) FROM \`$CMP\`.crm_accounts s WHERE s.salesforce_account_id_canonical IS NOT NULL AND s.salesforce_account_id_canonical NOT IN (SELECT salesforce_account_id_canonical FROM \`$DB\`.crm_accounts WHERE salesforce_account_id_canonical IS NOT NULL)")"
    echo "CRM identische PK + identische SF-ID: $(sql -e "SELECT COUNT(*) FROM \`$CMP\`.crm_accounts s JOIN \`$DB\`.crm_accounts l ON l.id=s.id AND l.salesforce_account_id_canonical<=>s.salesforce_account_id_canonical")  (0 = PK-Räume unabhängig → ID-Kollision relevant, siehe D-02)"
  fi
fi
info "Fertig (keine Änderungen durchgeführt)."
