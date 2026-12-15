#!/bin/bash
set -e
# Debe coincidir con working_dir / volumen de docker-compose.yml
BASE="/var/www/salade"

# Solo crea lo que falte. NUNCA borra los comprobantes de pago.
mkdir -p "$BASE/storage/framework/sessions" "$BASE/storage/framework/views" "$BASE/storage/framework/cache/data" \
         "$BASE/storage/logs" "$BASE/storage/app/private/comprobantes" \
         "$BASE/bootstrap/cache"

chown -R www-data:www-data "$BASE/storage" "$BASE/bootstrap/cache"
chmod -R ug+rwX "$BASE/storage" "$BASE/bootstrap/cache"
# comprobantes (datos de transferencias de clientes): solo www-data
chmod 700 "$BASE/storage/app/private/comprobantes"

exec "$@"
