#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – Schritt 02: isolierte lokale Kopie von dispo_mat_core anlegen.
# Quelle wird NUR gelesen (mysqldump --single-transaction). Ziel ist eine NEUE lokale DB
# dispo_initial_clone_<suffix>. Default = Dry-Run (zeigt nur den Plan).
#
# Aufruf:
#   02-create-isolated-clone.sh --clone-db dispo_initial_clone_20261208a            # Dry-Run
#   02-create-isolated-clone.sh --clone-db dispo_initial_clone_20261208a --apply    # legt Clone an
set -euo pipefail
# shellcheck source=lib.sh
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lib.sh"

CLONE=""; SRC="$SOURCE_DB_DEFAULT"; APPLY=0
while [ $# -gt 0 ]; do
  case "$1" in
    --clone-db) CLONE="$2"; shift 2 ;;
    --source-db) SRC="$2"; shift 2 ;;
    --apply) APPLY=1; shift ;;
    -h|--help) sed -n '2,10p' "$0"; exit 0 ;;
    *) die "Unbekannte Option: $1" ;;
  esac
done

[ -n "$CLONE" ] || die "--clone-db fehlt."
assert_local_host
assert_clone_db_name "$CLONE"
[ "$SRC" = "$SOURCE_DB_DEFAULT" ] || die "Quelle ist fest dispo_mat_core (war: '$SRC')."
db_exists "$SRC" || die "Quelle '$SRC' nicht vorhanden."
db_exists "$CLONE" && die "Clone-DB '$CLONE' existiert bereits – bewusst kein Überschreiben. Neuen Suffix wählen."

info "Quelle (read-only): $SRC · Tabellen: $(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${SRC}'")"
info "Ziel (neu, isoliert): $CLONE"

if [ "$APPLY" -ne 1 ]; then
  info "DRY-RUN – es wurde nichts angelegt. Mit --apply ausführen:"
  echo "  CREATE DATABASE \`$CLONE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  echo "  mysqldump --single-transaction --skip-routines --triggers --no-tablespaces $SRC | mysql $CLONE"
  echo "  CREATE TABLE $CLONE.$MARKER_TABLE (source_db, created_at, sha-Notiz)"
  exit 0
fi

info "Lege Clone an ..."
sql -e "CREATE DATABASE \`${CLONE}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
# --skip-routines: lokale XAMPP/MariaDB-Proc-Schema-Drift (mysql.proc) darf den Clone nicht blockieren.
"$MYSQLDUMP_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" \
  --single-transaction --skip-routines --triggers --no-tablespaces --default-character-set=utf8mb4 "$SRC" \
  | "$MYSQL_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" "$CLONE"

sql_db "$CLONE" -e "CREATE TABLE \`${MARKER_TABLE}\` (source_db VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, note VARCHAR(255) NULL)"
sql_db "$CLONE" -e "INSERT INTO \`${MARKER_TABLE}\` VALUES ('${SRC}', UTC_TIMESTAMP(), 'WP-P4-INITIAL-CLONE isolierte Kopie – nicht übertragen, nicht Staging')"

info "Clone angelegt. Tabellen: $(sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${CLONE}'") (inkl. Marker). Quelle unverändert."
info "Nächster Schritt: 03-cleanup-clone.sh --clone-db $CLONE --crm=<include|exclude>   (erst Dry-Run)"
