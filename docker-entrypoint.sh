#!/bin/sh

# Entrypoint para executar migrations, seeds, e tudo que for necessário para otimizar a inicialização da API de agora em diante.

set -e

DB_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"

if [ ! -f "$DB_PATH" ]; then
  mkdir -p "$(dirname "$DB_PATH")"
  touch "$DB_PATH"
  echo "Created SQLite database file: $DB_PATH"
  echo "Running migrations..."
  php /var/www/html/database/migrate.php
  echo "Running seed..."
  php /var/www/html/database/seed.php
else
  echo "SQLite database already exists: $DB_PATH"
fi

exec "$@"
