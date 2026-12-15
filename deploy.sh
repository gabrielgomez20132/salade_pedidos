#!/usr/bin/env bash
# =============================================================================
# deploy.sh — Salade Gourmet (Laravel 13) en el VPS
# =============================================================================
# Uso (desde /opt/docker/salade, como root):
#   ./deploy.sh                 # git pull + build + migraciones + caches
#   ./deploy.sh --no-pull       # despliega lo que ya hay en la carpeta
#   ./deploy.sh --branch dev    # otra rama (por defecto: main)
#
# Que hace, en orden:
#   1. trae el codigo (git pull --ff-only, aborta si hay cambios locales)
#   2. crea el .env la primera vez (desde deploy/production.env.example)
#   3. levanta los contenedores (SIN down -v)
#   4. composer install --no-dev
#   5. modo mantenimiento -> migraciones SOLO si hay nuevas (con backup antes)
#      -> carga de la carta (ProductSeeder) SOLO la primera vez (base vacia)
#   6. caches de config/rutas/vistas y salida del modo mantenimiento
#   7. prueba que /up responda
#
# IMPORTANTE: el ProductSeeder NO se vuelve a correr nunca solo. Si se corriera
# de nuevo pisaria los precios que el comercio cambio desde el panel
# ("Carta y precios"). Por eso no hay opcion --seed.
# =============================================================================
set -euo pipefail

COMPOSE_DIR="$(cd "$(dirname "$0")" && pwd)"
HOST_PORT="9020"
DO_PULL=1
BRANCH="main"

while [[ $# -gt 0 ]]; do
  case "$1" in
    --no-pull) DO_PULL=0 ;;
    --branch) shift; [[ $# -gt 0 ]] || { echo "ERROR: --branch necesita una rama" >&2; exit 1; }; BRANCH="$1" ;;
    -h|--help) echo "Uso: ./deploy.sh [--no-pull] [--branch <rama>]"; exit 0 ;;
    *) echo "ERROR: opcion desconocida: $1" >&2; exit 1 ;;
  esac
  shift
done

log() { echo -e "\n==> $*"; }
die() { echo "ERROR: $*" >&2; exit 1; }

[[ "$(id -u)" -eq 0 ]] || die "Corre este script como root (o con sudo)."
cd "$COMPOSE_DIR"
command -v docker >/dev/null || die "No esta instalado docker."

app()     { docker compose exec -T salade_app "$@"; }
artisan() { app php artisan "$@"; }
wait_app() {
  local i=0
  until docker compose exec -T salade_app php -v >/dev/null 2>&1; do
    i=$((i + 1)); [[ $i -lt 30 ]] || die "salade_app no responde"; sleep 2
  done
}

# ----------------------------------------------------------------------------- 1
log "1/7  Codigo"
if [[ "$DO_PULL" -eq 0 ]]; then
  echo "     git pull salteado (--no-pull)"
elif [[ ! -d .git ]]; then
  echo "     ${COMPOSE_DIR} no es un repo git: se despliega lo que hay"
else
  GIT="git -c safe.directory=${COMPOSE_DIR} -c core.fileMode=false"
  SUCIO="$($GIT status --porcelain --untracked-files=no)"
  [[ -z "$SUCIO" ]] || { echo "$SUCIO"; die "Hay cambios sin commitear en el server. Resolvelos o usa --no-pull."; }
  ANTES="$($GIT rev-parse --short HEAD)"
  $GIT fetch --prune origin "$BRANCH" || die "No pude hacer fetch de origin/${BRANCH}"
  $GIT checkout "$BRANCH" >/dev/null 2>&1 || die "No pude pararme en ${BRANCH}"
  $GIT merge --ff-only "origin/${BRANCH}" || die "La rama del server divergio de origin/${BRANCH}. Revisa a mano."
  DESPUES="$($GIT rev-parse --short HEAD)"
  if [[ "$ANTES" == "$DESPUES" ]]; then echo "     al dia en ${DESPUES}"; else echo "     ${ANTES} -> ${DESPUES}"; $GIT --no-pager log --oneline "${ANTES}..${DESPUES}" | sed 's/^/     /'; fi
fi

# ----------------------------------------------------------------------------- 2
log "2/7  .env"
if [[ ! -f .env ]]; then
  [[ -f deploy/production.env.example ]] || die "Falta deploy/production.env.example"
  cp deploy/production.env.example .env
  chmod 640 .env
  echo "     Se creo .env desde deploy/production.env.example."
  echo "     Completa APP_URL, DB_PASSWORD, PANEL_PASSWORD y SHOP_WHATSAPP, y volve a correr ./deploy.sh :"
  echo "       nano ${COMPOSE_DIR}/.env"
  exit 0
fi
grep -q '^APP_ENV=production' .env || echo "     AVISO: APP_ENV no es production en .env"
grep -q '^APP_DEBUG=false' .env    || echo "     AVISO: APP_DEBUG deberia ser false en produccion"
grep -q '^APP_URL=https://' .env   || echo "     AVISO: APP_URL deberia empezar con https://"
# El panel queda en internet: no se arranca con la clave de ejemplo ni la de desarrollo.
CLAVE="$(grep -E '^PANEL_PASSWORD=' .env | tail -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//')"
case "$CLAVE" in
  ""|cambiar_esta_clave|salade2026) die "PANEL_PASSWORD en .env es la de ejemplo o esta vacia. Pone una clave larga propia." ;;
esac
grep -qE '^SHOP_WHATSAPP=[0-9]{10,15}$' .env || echo "     AVISO: SHOP_WHATSAPP vacio o invalido: el boton de WhatsApp no aparece (solo digitos, ej. 5493834123456)"

# ----------------------------------------------------------------------------- 3
log "3/7  Contenedores (build + up, sin down -v)"
docker network inspect mysql_default >/dev/null 2>&1 || die "No existe la red mysql_default (MySQL compartido del VPS)."
docker compose build --pull salade_app
docker compose pull salade_nginx || true
docker compose up -d salade_app salade_nginx
wait_app
echo "     PHP $(docker compose exec -T salade_app php -r 'echo PHP_VERSION;' | tr -d '\r')"
if docker compose exec -T salade_nginx nginx -t >/dev/null 2>&1; then
  docker compose exec -T salade_nginx nginx -s reload
else
  docker compose exec -T salade_nginx nginx -t || true
  die "docker/nginx.conf tiene un error: no recargo para no tirar el sitio."
fi

# ----------------------------------------------------------------------------- 4
log "4/7  Composer"
app composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# ----------------------------------------------------------------------------- 5
log "5/7  Base de datos"
grep -q '^APP_KEY=base64:' .env || artisan key:generate --force
artisan config:clear >/dev/null
artisan down --retry=15 --refresh=15 || true
trap 'artisan up >/dev/null 2>&1 || true' EXIT

# Primera vez = la base todavia no tiene la tabla de migraciones.
ESTADO="$(artisan migrate:status 2>&1 | tr -d '\r' || true)"
PRIMERA=0
if echo "$ESTADO" | grep -qiE 'Migration table not found|No migrations found|doesn.t exist'; then
  PRIMERA=1
fi

if [[ "$PRIMERA" -eq 1 ]]; then
  echo "     base nueva: se crean todas las tablas"
  artisan migrate --force
  echo "     cargando la carta (ProductSeeder, solo esta vez)"
  artisan db:seed --class='Database\Seeders\ProductSeeder' --force
elif echo "$ESTADO" | grep -qE 'Pending|Pendiente'; then
  echo "     migraciones pendientes:"
  echo "$ESTADO" | grep -E 'Pending|Pendiente' | sed 's/^ */       /'
  ./backup.sh --solo-base || die "Fallo el backup: no migro."
  artisan migrate --force
else
  echo "     sin migraciones nuevas: no se toca la base"
fi

# ----------------------------------------------------------------------------- 6
log "6/7  Caches"
artisan optimize:clear >/dev/null
artisan config:cache
artisan route:cache
artisan view:cache
artisan event:cache
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
artisan up
trap - EXIT

# ----------------------------------------------------------------------------- 7
log "7/7  Prueba"
if curl -fsS -o /dev/null "http://172.17.0.1:${HOST_PORT}/up"; then
  echo "     /up responde OK"
else
  die "El sitio no responde en http://172.17.0.1:${HOST_PORT}/up — mira: docker compose logs --tail=80"
fi

APP_URL="$(grep '^APP_URL=' .env | cut -d= -f2-)"
echo
echo "=============================================="
echo " Deploy OK  ->  ${APP_URL}   (panel: ${APP_URL}/panel)"
echo " Puerto interno: 172.17.0.1:${HOST_PORT} (nginx-proxy)"
echo " Comprobantes: ${COMPOSE_DIR}/storage/app/private/comprobantes"
echo " Backups: ${COMPOSE_DIR}/backups  (./backup.sh)"
echo "=============================================="
