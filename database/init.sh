#!/bin/bash
# Exécuté par l'image MariaDB uniquement quand le volume est vide.
# Après une modification de database/ : docker compose down -v && docker compose up
set -e

client() { mariadb --default-character-set=utf8mb4 -uroot -p"$MARIADB_ROOT_PASSWORD" "$@"; }

# Base du site : structure + données
client "$MARIADB_DATABASE" < /sql/schema.sql
client "$MARIADB_DATABASE" < /sql/donnees.sql

# Base des tests Pest : structure seule
client -e "CREATE DATABASE ${MARIADB_DATABASE}_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
           GRANT ALL PRIVILEGES ON ${MARIADB_DATABASE}_test.* TO '$MARIADB_USER'@'%';"
client "${MARIADB_DATABASE}_test" < /sql/schema.sql
