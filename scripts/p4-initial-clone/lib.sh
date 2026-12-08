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

# Marker-Tabelle: beweist, dass die DB von 02-create-isolated-clone.sh angelegt wurde
MARKER_TABLE="_initial_clone_marker"
