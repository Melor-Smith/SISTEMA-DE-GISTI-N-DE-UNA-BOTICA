#!/bin/bash
# Se ejecuta al final de la carga inicial del contenedor.
# 04_roles.sql crea app_web con una clave de ejemplo; aquí se reemplaza por la
# de APP_WEB_PASSWORD (archivo .env de la raíz del proyecto, que no se sube a Git).
set -e

if [ -z "$APP_WEB_PASSWORD" ]; then
  echo "AVISO: APP_WEB_PASSWORD está vacío; app_web conserva la clave de ejemplo." >&2
  exit 0
fi

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" -v clave="$APP_WEB_PASSWORD" <<'EOSQL'
ALTER ROLE app_web PASSWORD :'clave';
EOSQL

echo "Clave de app_web actualizada."
