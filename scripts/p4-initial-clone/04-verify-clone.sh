#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Schritt 04: rein lesende Verifikation (Soll/Ist) einer bereinigten Clone-DB
# oder – mit --mode=source – eines Vorab-Berichts über die Quelle dispo_mat_core (nur Lesen).
#
# Exit 0 = alle harten Prüfungen PASS; Exit 1 = mindestens ein FAIL.
#
# Aufruf:
#   04-verify-clone.sh --db dispo_initial_clone_20261208a --crm=exclude
#   04-verify-clone.sh --db dispo_mat_core --mode=source --crm=exclude   # zeigt, was NOCH zu bereinigen wäre
set -euo pipefail
# shellcheck source=lib.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib.sh"

DB=""; CRM=""; MODE="clone"
while [ $# -gt 0 ]; do
  case "$1" in
    --db) DB="$2"; shift 2 ;;
    --crm=*) CRM="${1#--crm=}"; shift ;;
    --crm) CRM="$2"; shift 2 ;;
    --mode=*) MODE="${1#--mode=}"; shift ;;
    -h|--help) sed -n '2,11p' "$0"; exit 0 ;;
    *) die "Unbekannte Option: $1" ;;
  esac
done
[ -n "$DB" ] || die "--db fehlt."
assert_local_host
assert_crm_mode "$CRM"
case "$MODE" in clone|source) ;; *) die "--mode=clone|source" ;; esac
case "$DB" in spn26jz7_*|*staging*) die "Staging-DB wird von diesem Skript nie kontaktiert." ;; esac
if [ "$MODE" = "clone" ]; then assert_clone_db_name "$DB"; fi
db_exists "$DB" || die "DB '$DB' nicht vorhanden."

FAILS=0
check() { # name expected actual
  if [ "$2" = "$3" ]; then printf '  PASS  %-58s Soll=%s Ist=%s\n' "$1" "$2" "$3"
  else printf '  FAIL  %-58s Soll=%s Ist=%s\n' "$1" "$2" "$3"; FAILS=$((FAILS + 1)); fi
}
report() { printf '  INFO  %-58s %s\n' "$1" "$2"; }

info "Verifikation DB=$DB mode=$MODE crm=$CRM (read-only)"

echo "== V1 Klassifikationsabdeckung =="
known="$(initial_clone_all_known_tables | sort -u)"
actual="$(sql -e "SELECT table_name FROM information_schema.tables WHERE table_schema='${DB}' AND table_type='BASE TABLE' AND table_name<>'${MARKER_TABLE}' ORDER BY 1" | sort -u)"
check "unklassifizierte Tabellen" "0" "$(comm -13 <(echo "$known") <(echo "$actual") | grep -c . || true)"

echo "== V2 STRIP-Tabellen leer =="
STRIP_TABLES="$(initial_clone_strip_tables "$CRM")"
while read -r t; do
  [ -n "$t" ] || continue
  table_exists "$DB" "$t" || continue
  c="$(count_rows "$DB" "$t")"
  if [ "$MODE" = "clone" ]; then check "STRIP $t" "0" "$c"; else report "STRIP $t (noch zu entfernen)" "$c"; fi
done <<< "$STRIP_TABLES"
# C6: Standardangebote sind STRIP. Quelle mit fachlichen Vorlagen darf nicht stillschweigend verworfen werden.
if table_exists "$DB" standard_offers && table_exists "$DB" standard_offer_versions; then
  so="$(count_rows "$DB" standard_offers)"
  sov="$(count_rows "$DB" standard_offer_versions)"
  if [ "$MODE" = "source" ]; then
    if [ "$so" != "0" ] || [ "$sov" != "0" ]; then
      check "C6 standard_offers STRIP nur bei 0 Zeilen (sonst Umklassifikation)" "0/0" "${so}/${sov}"
    else
      check "C6 standard_offers/versions leer → STRIP beibehalten" "0/0" "${so}/${sov}"
    fi
  else
    check "C6 standard_offers nach STRIP" "0" "$so"
    check "C6 standard_offer_versions nach STRIP" "0" "$sov"
  fi
fi

echo "== V3 Transfer-Fachdaten (Soll lokal ACCEPTED) =="
check "inventories" "14" "$(count_rows "$DB" inventories)"
check "advertising_media" "42" "$(count_rows "$DB" advertising_media)"
check "inventory_medium_rules" "202" "$(count_rows "$DB" inventory_medium_rules)"
check "social_service_types" "17" "$(count_rows "$DB" social_service_types)"
# D-06: nach Cleanup keine Testzeile 1234; Tabelle ist TRANSFER (fachliche Social-Preise)
if table_exists "$DB" social_price_lists; then
  if [ "$MODE" = "clone" ]; then
    check "social_price_lists ohne D-06-Testzeile 1234" "0" "$(sql_db "$DB" -e "SELECT COUNT(*) FROM social_price_lists WHERE unit_price='1234.00' AND name LIKE '%Festpreeeis%'")"
    report "social_price_lists Zeilen (Transfer, nach D-06)" "$(count_rows "$DB" social_price_lists)"
  else
    report "social_price_lists (Quelle; D-06-Testzeile prüfen)" "$(sql_db "$DB" -e "SELECT COUNT(*), SUM(unit_price='1234.00') FROM social_price_lists" | tr '\t' '/')"
  fi
fi
for optional in social_addon_policies social_booster_price_lists swf_schedules; do
  if table_exists "$DB" "$optional"; then
    report "$optional (Pre-UAT-Transfer)" "$(count_rows "$DB" "$optional")"
  else
    report "$optional" "fehlt (erscheint nach Feature-Migration auf dem Clone)"
  fi
done
check "production_price_lists aktiv 2027 (>=8 laut Katalog)" "ok" "$([ "$(sql_db "$DB" -e "SELECT COUNT(*) FROM production_price_lists WHERE status='active' AND year=2027" 2>/dev/null || echo 0)" -ge 8 ] && echo ok || echo zu-wenig)"
report "price_lists Status" "$(sql_db "$DB" -e "SELECT status, COUNT(*) FROM price_lists GROUP BY status" | tr '\t\n' ': ')"
report "oa_tkp_price_lists Status (S7-PO-04 NICHT behoben, siehe D-03 – 1:1 übernehmen)" "$(sql_db "$DB" -e "SELECT status, COUNT(*) FROM oa_tkp_price_lists GROUP BY status" | tr '\t\n' ': ')"

echo "== V4 CRM =="
if [ "$CRM" = "include" ]; then
  if [ "$MODE" = "clone" ]; then
    check "crm_accounts provisional" "0" "$(sql_db "$DB" -e "SELECT COUNT(*) FROM crm_accounts WHERE is_provisional=1")"
    check "crm_account_versions.created_by_id NOT NULL" "0" "$(sql_db "$DB" -e "SELECT COUNT(*) FROM crm_account_versions WHERE created_by_id IS NOT NULL")"
    check "crm_account_versions.crm_import_id NOT NULL" "0" "$(sql_db "$DB" -e "SELECT COUNT(*) FROM crm_account_versions WHERE crm_import_id IS NOT NULL")"
    check "crm_accounts ohne current_version" "0" "$(sql_db "$DB" -e "SELECT COUNT(*) FROM crm_accounts WHERE current_version_id IS NULL")"
  else
    report "crm_accounts provisional (zu entfernen)" "$(sql_db "$DB" -e "SELECT COUNT(*) FROM crm_accounts WHERE is_provisional=1")"
  fi
  report "crm_accounts gesamt" "$(count_rows "$DB" crm_accounts)"
else
  report "CRM exclude – Staging-CRM bleibt unberührt" "kein Transfer"
fi

echo "== V5 Orphan-Check (ein- und mehrspaltige FKs; nur Tabellen mit Zeilen) =="
orph=0
STRIP_LIST_FILE="$(mktemp -t initial-clone-strip)"
initial_clone_strip_tables "$CRM" > "$STRIP_LIST_FILE"
while IFS=$'\t' read -r tbl col rtbl rcol; do
  [ -n "$tbl" ] || continue
  tc="$(count_rows "$DB" "$tbl")"; [ "$tc" -gt 0 ] || continue
  n="$(sql_db "$DB" -e "SELECT COUNT(*) FROM \`$tbl\` c LEFT JOIN \`$rtbl\` p ON c.\`$col\` = p.\`$rcol\` WHERE c.\`$col\` IS NOT NULL AND p.\`$rcol\` IS NULL")"
  if [ "$n" != "0" ]; then echo "  FAIL  Orphan $tbl.$col -> $rtbl.$rcol : $n"; orph=$((orph + n)); fi
done < <(sql -e "SELECT k.table_name, k.column_name, k.referenced_table_name, k.referenced_column_name FROM information_schema.key_column_usage k WHERE k.table_schema='${DB}' AND k.referenced_table_name IS NOT NULL AND k.table_name<>'${MARKER_TABLE}' AND (SELECT COUNT(*) FROM information_schema.key_column_usage k2 WHERE k2.constraint_schema=k.constraint_schema AND k2.table_name=k.table_name AND k2.constraint_name=k.constraint_name)=1")
# Composite FKs (aktuell Snapshot-intern, 2 Spalten) – vollständige Prüfung; STRIP in source nur INFO
while IFS=$'\t' read -r cname tbl rtbl col_count; do
  [ -n "$cname" ] || continue
  if [ "$col_count" -gt 2 ]; then
    echo "  FAIL  Unsupported composite FK $cname ($col_count cols) – fail-closed"
    orph=$((orph + 1))
    continue
  fi
  tc="$(count_rows "$DB" "$tbl")"; [ "$tc" -gt 0 ] || continue
  cols="$(sql -e "SELECT column_name FROM information_schema.key_column_usage WHERE constraint_schema='${DB}' AND constraint_name='${cname}' AND table_name='${tbl}' ORDER BY ordinal_position" | paste -sd ',' -)"
  rcols="$(sql -e "SELECT referenced_column_name FROM information_schema.key_column_usage WHERE constraint_schema='${DB}' AND constraint_name='${cname}' AND table_name='${tbl}' ORDER BY ordinal_position" | paste -sd ',' -)"
  IFS=',' read -r c1 c2 <<< "$cols"
  IFS=',' read -r r1 r2 <<< "$rcols"
  n="$(sql_db "$DB" -e "SELECT COUNT(*) FROM \`$tbl\` c LEFT JOIN \`$rtbl\` p ON c.\`$c1\`=p.\`$r1\` AND c.\`$c2\`=p.\`$r2\` WHERE (c.\`$c1\` IS NOT NULL OR c.\`$c2\` IS NOT NULL) AND p.\`$r1\` IS NULL")"
  if [ "$n" != "0" ]; then
    if [ "$MODE" = "source" ] && grep -qx "$tbl" "$STRIP_LIST_FILE"; then
      report "Composite-Orphan in STRIP $cname $tbl->$rtbl (wird bereinigt)" "$n"
    else
      echo "  FAIL  Orphan composite $cname $tbl -> $rtbl : $n"; orph=$((orph + n))
    fi
  fi
done < <(sql -e "SELECT k.constraint_name, k.table_name, k.referenced_table_name, COUNT(*) FROM information_schema.key_column_usage k WHERE k.table_schema='${DB}' AND k.referenced_table_name IS NOT NULL AND k.table_name<>'${MARKER_TABLE}' GROUP BY k.constraint_name, k.table_name, k.referenced_table_name HAVING COUNT(*)>1 ORDER BY 1")
rm -f "$STRIP_LIST_FILE"
check "Orphan-Zeilen (inkl. Composite-FKs)" "0" "$orph"
[ "$FAILS" -eq 0 ] || true

echo "== V6 Schema-Historie (kein hartes Soll „80“) =="
report "migrations_count" "$(count_rows "$DB" migrations)"
report "migrations_sha256" "$(sql_db "$DB" -e "SELECT migration FROM migrations ORDER BY migration" | shasum -a 256 | awk '{print $1}')"
report "tables_count" "$(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${DB}' AND table_type='BASE TABLE' AND table_name<>'${MARKER_TABLE}'")"

echo "== V7 Preserve-/Preflight-Fingerprints (CHECKSUM+Counts, kein Content-Leak) =="
report "preserve_state_sha256" "$(preserve_state_fingerprint "$DB" "$CRM")"
report "target_preflight_sha256" "$(target_preflight_fingerprint "$DB" "$CRM")"

echo
if [ "$FAILS" -eq 0 ]; then info "ERGEBNIS: PASS (0 FAIL)"; exit 0; else info "ERGEBNIS: FAIL ($FAILS Prüfungen)"; exit 1; fi
