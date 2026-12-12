#!/usr/bin/env bash
# WP-P4-INITIAL-CLONE – gemeinsame Guards. Wird nur gesourced.
# Sicherheitsprinzipien:
#   - Quelle (dispo_mat_core) wird ausschließlich gelesen.
#   - Schreibende Skripte arbeiten nur auf lokalen Clone-DBs mit Präfix dispo_initial_clone_.
#   - Staging (spn26jz7_*) wird von keinem Skript hier kontaktiert.
#   - Zugangsdaten nie im Skript: MYSQL_PWD oder ~/.my.cnf verwenden.

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=tables.sh
source "${SCRIPT_DIR}/tables.sh"

MYSQL_HOST="${MYSQL_HOST:-127.0.0.1}"
MYSQL_PORT="${MYSQL_PORT:-3306}"
MYSQL_USER="${MYSQL_USER:-root}"
SOURCE_DB_DEFAULT="dispo_mat_core"

if [ -x /Applications/XAMPP/xamppfiles/bin/mysql ]; then
  MYSQL_BIN="/Applications/XAMPP/xamppfiles/bin/mysql"
  MYSQLDUMP_BIN="/Applications/XAMPP/xamppfiles/bin/mysqldump"
else
  MYSQL_BIN="$(command -v mysql)"
  MYSQLDUMP_BIN="$(command -v mysqldump)"
fi

die() { echo "ABBRUCH: $*" >&2; exit 2; }
info() { echo "[$(date -u +%H:%M:%SZ)] $*"; }

sql()    { "$MYSQL_BIN" -h"$MYSQL_HOST" -P"$MYSQL_PORT" -u"$MYSQL_USER" -N -B "$@"; }
sql_db() { local db="$1"; shift; sql "$db" "$@"; }

assert_local_host() {
  case "$MYSQL_HOST" in
    127.0.0.1|localhost|::1) ;;
    *) die "MYSQL_HOST='$MYSQL_HOST' ist nicht lokal. Diese Skripte laufen ausschließlich gegen die lokale Entwicklungs-DB." ;;
  esac
}

# Datenbanken, die niemals Ziel (oder Clone) sein dürfen
assert_not_protected_db() {
  local db="$1"
  case "$db" in
    dispo_mat_core|dispo|dispo_test|mysql|information_schema|performance_schema|phpmyadmin|sys|test|laravel)
      die "Datenbank '$db' ist geschützt (Quelle/Systemdatenbank) und darf nicht Ziel sein." ;;
    spn26jz7_*|*staging*|*prod*|*produktion*)
      die "Datenbankname '$db' sieht nach Staging/Produktion aus – verboten." ;;
  esac
}

# Clone-DB: strenges Namensschema
assert_clone_db_name() {
  local db="$1"
  assert_not_protected_db "$db"
  if ! [[ "$db" =~ ^dispo_initial_clone_[a-z0-9_]{3,40}$ ]]; then
    die "Clone-DB muss dem Schema ^dispo_initial_clone_[a-z0-9_]{3,40}\$ entsprechen (war: '$db')."
  fi
}

db_exists() {
  local db="$1"
  [ -n "$(sql -e "SELECT schema_name FROM information_schema.schemata WHERE schema_name='${db}'")" ]
}

table_exists() { # db table
  [ -n "$(sql -e "SELECT table_name FROM information_schema.tables WHERE table_schema='$1' AND table_name='$2'")" ]
}

count_rows() { # db table
  sql_db "$1" -e "SELECT COUNT(*) FROM \`$2\`"
}

assert_crm_mode() {
  case "${1:-}" in include|exclude) ;; *) die "--crm=include|exclude ist Pflicht (PO-Entscheidung D-02)." ;; esac
}

# Fail-closed Gate: MariaDB/MySQL wertet beide IF()-Zweige aus – daher kein
# `IF(ok, 1, (SELECT ABORT_…))`. Stattdessen PREPARE + SIGNAL nur bei Fehler.
# Aufruf: sql_abort_unless_zero "@__strip_users" "ABORT_STRIP_NOT_EMPTY_users"
sql_abort_unless_zero() {
  local var="$1" msg="$2"
  echo "SET @__abort_sql := IF(${var}=0, 'DO 0', 'SIGNAL SQLSTATE ''45000'' SET MESSAGE_TEXT=''${msg}''');"
  echo "PREPARE __abort_stmt FROM @__abort_sql;"
  echo "EXECUTE __abort_stmt;"
  echo "DEALLOCATE PREPARE __abort_stmt;"
}

# Aufruf: sql_abort_unless_eq "@__cnt_x" "17" "ABORT_ROWCOUNT_MISMATCH_x"
sql_abort_unless_eq() {
  local var="$1" expected="$2" msg="$3"
  echo "SET @__abort_sql := IF(${var}=${expected}, 'DO 0', 'SIGNAL SQLSTATE ''45000'' SET MESSAGE_TEXT=''${msg}''');"
  echo "PREPARE __abort_stmt FROM @__abort_sql;"
  echo "EXECUTE __abort_stmt;"
  echo "DEALLOCATE PREPARE __abort_stmt;"
}

# Marker-Tabelle: beweist, dass die DB von 02-create-isolated-clone.sh angelegt wurde
MARKER_TABLE="_initial_clone_marker"

# Preserve auf Staging = STRIP-Klassifikation (wird nicht übertragen).
# Deterministischer Fingerprint ohne Inhalts-Leak: CHECKSUM TABLE + Zeilenzahl.
# crm=exclude: CRM-Tabellen gehören zum Preserve-Fingerprint.
preserve_state_fingerprint() {
  local db="$1" crm="${2:-exclude}"
  local tables t
  tables="$(initial_clone_strip_tables "$crm")"
  {
    echo "crm_mode=${crm}"
    while read -r t; do
      [ -n "$t" ] || continue
      table_exists "$db" "$t" || continue
      # CHECKSUM TABLE liefert deterministicen Hash ohne Zellinhalte in Logs
      sql -e "CHECKSUM TABLE \`${db}\`.\`${t}\`"
      echo "rows:${t}=$(count_rows "$db" "$t")"
    done <<< "$tables"
  } | shasum -a 256 | awk '{print $1}'
}

# Ziel-Ausgangsstand: Preserve + aktuelle Transfer-Counts/Checksums (Drift vor Apply).
target_preflight_fingerprint() {
  local db="$1" crm="${2:-exclude}"
  local tables t
  {
    echo "preserve=$(preserve_state_fingerprint "$db" "$crm")"
    echo "schema_mig=$(schema_fingerprint_migrations_sha "$db")"
    echo "schema_tab=$(schema_fingerprint_tables_sha "$db")"
    tables="$(initial_clone_transfer_tables "$crm")"
    while read -r t; do
      [ -n "$t" ] || continue
      table_exists "$db" "$t" || continue
      sql -e "CHECKSUM TABLE \`${db}\`.\`${t}\`"
      echo "xfer_rows:${t}=$(count_rows "$db" "$t")"
    done <<< "$tables"
  } | shasum -a 256 | awk '{print $1}'
}

# Schema-Fingerprint-Bausteine (Marker-Tabelle ausgeschlossen – Staging hat sie nicht).
schema_fingerprint_migrations_sha() {
  local db="$1"
  sql_db "$db" -e "SELECT migration FROM migrations ORDER BY migration" | shasum -a 256 | awk '{print $1}'
}
schema_fingerprint_tables_sha() {
  local db="$1"
  sql -e "SELECT table_name, engine, table_collation FROM information_schema.tables WHERE table_schema='${db}' AND table_type='BASE TABLE' AND table_name<>'${MARKER_TABLE}' ORDER BY 1" | shasum -a 256 | awk '{print $1}'
}
schema_fingerprint_columns_sha() {
  local db="$1"
  sql -e "SELECT table_name, column_name, column_type, is_nullable, column_key, extra FROM information_schema.columns WHERE table_schema='${db}' AND table_name<>'${MARKER_TABLE}' ORDER BY 1,2" | shasum -a 256 | awk '{print $1}'
}
schema_fingerprint_indexes_sha() {
  local db="$1"
  sql -e "SELECT table_name, index_name, non_unique, seq_in_index, column_name FROM information_schema.statistics WHERE table_schema='${db}' AND table_name<>'${MARKER_TABLE}' ORDER BY 1,2,4" | shasum -a 256 | awk '{print $1}'
}
schema_fingerprint_fks_sha() {
  local db="$1"
  sql -e "SELECT table_name, column_name, referenced_table_name, referenced_column_name, constraint_name FROM information_schema.key_column_usage WHERE table_schema='${db}' AND referenced_table_name IS NOT NULL AND table_name<>'${MARKER_TABLE}' ORDER BY 1,2,5" | shasum -a 256 | awk '{print $1}'
}
schema_non_innodb_count() {
  local db="$1"
  sql -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${db}' AND table_type='BASE TABLE' AND table_name<>'${MARKER_TABLE}' AND UPPER(IFNULL(engine,''))<>'INNODB'"
}

# Erzeugt Orphan-Abort-SQL für zusammengesetzte FKs (fail-closed bei >2 Spalten).
# Ausgabe: SQL-Statements auf stdout.
emit_composite_fk_orphan_gates() {
  local db="$1"
  local constraints
  constraints="$(sql -e "
    SELECT k.constraint_name, k.table_name, k.referenced_table_name, COUNT(*) AS col_count
    FROM information_schema.key_column_usage k
    WHERE k.table_schema='${db}' AND k.referenced_table_name IS NOT NULL AND k.table_name<>'${MARKER_TABLE}'
    GROUP BY k.constraint_name, k.table_name, k.referenced_table_name
    HAVING COUNT(*) > 1
    ORDER BY 1
  ")"
  [ -n "$constraints" ] || return 0
  while IFS=$'\t' read -r cname tbl rtbl col_count; do
    [ -n "$cname" ] || continue
    if [ "$col_count" -gt 2 ]; then
      die "Nicht unterstützter zusammengesetzter FK (${col_count} Spalten): ${cname} auf ${tbl} → fail-closed."
    fi
    local cols rcols
    cols="$(sql -e "
      SELECT column_name FROM information_schema.key_column_usage
      WHERE constraint_schema='${db}' AND constraint_name='${cname}' AND table_name='${tbl}'
      ORDER BY ordinal_position
    " | paste -sd ',' -)"
    rcols="$(sql -e "
      SELECT referenced_column_name FROM information_schema.key_column_usage
      WHERE constraint_schema='${db}' AND constraint_name='${cname}' AND table_name='${tbl}'
      ORDER BY ordinal_position
    " | paste -sd ',' -)"
    local c1 c2 r1 r2
    IFS=',' read -r c1 c2 <<< "$cols"
    IFS=',' read -r r1 r2 <<< "$rcols"
    [ -n "$c1" ] && [ -n "$c2" ] && [ -n "$r1" ] && [ -n "$r2" ] || die "Composite-FK ${cname}: Spaltenauflösung fehlgeschlagen."
    local safe
    safe="$(echo "${tbl}_${cname}" | tr -c 'A-Za-z0-9_' '_')"
    echo "SET @__orph_${safe} := (SELECT COUNT(*) FROM \`${tbl}\` c LEFT JOIN \`${rtbl}\` p ON c.\`${c1}\` = p.\`${r1}\` AND c.\`${c2}\` = p.\`${r2}\` WHERE (c.\`${c1}\` IS NOT NULL OR c.\`${c2}\` IS NOT NULL) AND p.\`${r1}\` IS NULL);"
    sql_abort_unless_zero "@__orph_${safe}" "ABORT_ORPHAN_COMPOSITE_${safe}"
  done <<< "$constraints"
}
