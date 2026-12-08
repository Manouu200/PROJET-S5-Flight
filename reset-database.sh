#!/usr/bin/env sh
set -eu

# Résout la racine du projet depuis l’emplacement de ce script.
PROJECT_ROOT="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
DB_FILE="$PROJECT_ROOT/database.sqlite"

rm -f "$DB_FILE"
sqlite3 "$DB_FILE" < "$PROJECT_ROOT/docs/db/shema.sql"
sqlite3 "$DB_FILE" < "$PROJECT_ROOT/docs/db/seed.sql"

printf 'Base réinitialisée : %s\n' "$DB_FILE"
