#!/usr/bin/env bash
# =============================================================================
# conservar_config.sh — guarda y devuelve la CONFIGURACION (no los pedidos)
# =============================================================================
#   bash conservar_config.sh guardar     copia productos (precios, fotos, activos),
#                                        zonas de envio (precios y radios) y ajustes
#                                        (WhatsApp, alias, centro del mapa, etc.)
#   bash conservar_config.sh restaurar   vuelve a poner esos datos (reemplaza esas 3 tablas)
#
# Pensado para usarlo alrededor de "migrate:fresh --seed":
#   1) bash conservar_config.sh guardar
#   2) ./backup.sh --solo-base
#   3) docker compose exec salade_app php artisan migrate:fresh --seed --force
#   4) bash conservar_config.sh restaurar
# NO guarda pedidos, comprobantes ni cierres de caja.
# =============================================================================
set -euo pipefail
cd "$(cd "$(dirname "$0")" && pwd)"
ARCH="backups/config_conservada.sql"
TABLAS="products delivery_zones settings"

die() { echo "ERROR: $*" >&2; exit 1; }
leer() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
DB_HOST="$(leer DB_HOST)"; DB_PORT="$(leer DB_PORT)"; DB_DATABASE="$(leer DB_DATABASE)"
DB_USERNAME="$(leer DB_USERNAME)"; DB_PASSWORD="$(leer DB_PASSWORD)"
[[ -n "$DB_HOST" && -n "$DB_DATABASE" ]] || die "no pude leer los datos de la base del .env"

case "${1:-}" in
  guardar)
    mkdir -p backups; chmod 700 backups
    echo "Guardando: $TABLAS"
    # shellcheck disable=SC2086
    docker compose exec -T -e MYSQL_PWD="$DB_PASSWORD" salade_app \
      mysqldump -h"$DB_HOST" -P"${DB_PORT:-3306}" -u"$DB_USERNAME" \
      --no-create-info --complete-insert --single-transaction --no-tablespaces \
      "$DB_DATABASE" $TABLAS > "$ARCH.tmp"
    [[ "$(tail -1 "$ARCH.tmp")" == *"Dump completed"* ]] || { rm -f "$ARCH.tmp"; die "el guardado salio incompleto"; }
    mv "$ARCH.tmp" "$ARCH"; chmod 600 "$ARCH"
    echo "OK -> $ARCH"
    for t in $TABLAS; do
      printf '   %-16s %s filas\n' "$t" "$(grep -c "^INSERT INTO \`$t\`" "$ARCH" | tr -d ' ' || true)"
    done
    echo "(cada INSERT puede traer varias filas; lo importante es que las 3 tablas figuren)"
    ;;
  restaurar)
    [[ -s "$ARCH" ]] || die "no hay nada guardado en $ARCH: primero corre 'guardar'"
    echo "Restaurando configuracion desde $ARCH (reemplaza: $TABLAS)"
    { echo "SET FOREIGN_KEY_CHECKS=0;"
      for t in $TABLAS; do echo "DELETE FROM \`$t\`;"; done
      cat "$ARCH"
      echo "SET FOREIGN_KEY_CHECKS=1;"
    } | docker compose exec -T -e MYSQL_PWD="$DB_PASSWORD" salade_app \
        mysql -h"$DB_HOST" -P"${DB_PORT:-3306}" -u"$DB_USERNAME" "$DB_DATABASE"
    docker compose exec -T salade_app php artisan cache:clear >/dev/null 2>&1 || true
    echo "OK. Entra a Configuraciones y a Precios para comprobar."
    ;;
  *)
    echo "Uso: bash conservar_config.sh guardar | restaurar"; exit 1 ;;
esac
