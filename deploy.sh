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
#      -> seeders SOLO los nuevos (salade:seed-pending; queda registro en la tabla seeder_runs)
#   6. caches de config/rutas/vistas y salida del modo mantenimiento
#   7. prueba que /up y la carta respondan
#
# Seeders: para agregar datos nuevos (ej. productos nuevos) crear una clase nueva en
# database/seeders/ (ej. NuevosProductosSeeder). En el proximo deploy corre UNA vez.
# Cada seeder tiene que ser idempotente. El ProductSeeder nunca pisa precios del panel.
#
# Si algo falla despues de bajar el codigo, el script imprime como volver a la version
# anterior. Todo lo que muestra tambien queda en deploy.log.
# =============================================================================
set -euo pipefail

COMPOSE_DIR="$(cd "$(dirname "$0")" && pwd)"
HOST_PORT="9021"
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

# un solo deploy a la vez + registro en deploy.log
exec 9>"$COMPOSE_DIR/.deploy.lock"
flock -n 9 || die "Ya hay otro deploy corriendo."
exec > >(tee -a "$COMPOSE_DIR/deploy.log") 2>&1
echo "######## deploy $(date '+%F %T') ########"
ANTES=""
trap 'rc=$?; if [[ $rc -ne 0 ]]; then echo; echo "!! El deploy fallo (codigo $rc)."; if [[ -n "$ANTES" ]]; then echo "   Para volver al codigo anterior:  git checkout $ANTES && ./deploy.sh --no-pull"; fi; echo "   Logs: docker compose logs --tail=80   |   storage/logs/laravel-*.log"; fi' EXIT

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
grep -qE '^SHOP_WHATSAPP=[0-9]{10,15}$' .env || echo "     AVISO: SHOP_WHATSAPP vacio en .env: cargalo desde el panel (Configuraciones > Telefono del local) o aca (solo digitos, ej. 5493834123456)"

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
trap 'rc=$?; artisan up >/dev/null 2>&1 || true; if [[ $rc -ne 0 ]]; then echo; echo "!! El deploy fallo (codigo $rc)."; [[ -n "$ANTES" ]] && echo "   Para volver al codigo anterior:  git checkout $ANTES && ./deploy.sh --no-pull"; echo "   Logs: docker compose logs --tail=80   |   storage/logs/laravel-*.log"; fi' EXIT

# Primera vez = la base todavia no tiene la tabla de migraciones.
ESTADO="$(artisan migrate:status 2>&1 | tr -d '\r' || true)"
PRIMERA=0
if echo "$ESTADO" | grep -qiE 'Migration table not found|No migrations found|doesn.t exist'; then
  PRIMERA=1
fi

if [[ "$PRIMERA" -eq 1 ]]; then
  echo "     base nueva: se crean todas las tablas"
  artisan migrate --force
elif echo "$ESTADO" | grep -qE 'Pending|Pendiente'; then
  echo "     migraciones pendientes:"
  echo "$ESTADO" | grep -E 'Pending|Pendiente' | sed 's/^ */       /'
  ./backup.sh --solo-base || die "Fallo el backup: no migro."
  artisan migrate --force
else
  echo "     sin migraciones nuevas: no se toca la base"
fi

# Seeders nuevos (los ya corridos no se repiten). Si hay alguno y no se hizo backup, se hace.
PEND="$(artisan salade:seed-pending --list 2>/dev/null | tr -d '\r' || true)"
if [[ -n "$PEND" ]]; then
  echo "     seeders nuevos:"; echo "$PEND" | sed 's/^/       /'
  if [[ "$PRIMERA" -eq 0 ]] && ! echo "$ESTADO" | grep -qE 'Pending|Pendiente'; then
    ./backup.sh --solo-base || die "Fallo el backup: no cargo seeders."
  fi
fi
artisan salade:seed-pending

# ----------------------------------------------------------------------------- 6
log "6/7  Caches"
artisan optimize:clear >/dev/null
artisan config:cache
artisan route:cache
artisan view:cache
artisan event:cache
mkdir -p public/uploads/carta
chown -R www-data:www-data storage bootstrap/cache public/uploads 2>/dev/null || true
artisan up
trap - EXIT

# ----------------------------------------------------------------------------- 7
log "7/7  Prueba"
curl -fsS -o /dev/null "http://172.17.0.1:${HOST_PORT}/up" || die "El sitio no responde en http://172.17.0.1:${HOST_PORT}/up — mira: docker compose logs --tail=80"
echo "     /up responde OK"
CODE="$(curl -s -o /dev/null -w '%{http_code}' "http://172.17.0.1:${HOST_PORT}/")"
[[ "$CODE" == "200" ]] || die "La carta (/) devolvio HTTP ${CODE}: mira storage/logs/laravel-*.log"
echo "     la carta (/) responde 200"
docker image prune -f >/dev/null 2>&1 || true

APP_URL="$(grep '^APP_URL=' .env | cut -d= -f2-)"
echo
echo "=============================================="
echo " Deploy OK  ->  ${APP_URL}   (panel: ${APP_URL}/panel)"
echo " Puerto interno: 172.17.0.1:${HOST_PORT} (nginx-proxy)"
echo " Comprobantes: ${COMPOSE_DIR}/storage/app/private/comprobantes"
echo " Backups: ${COMPOSE_DIR}/backups  (./backup.sh)"
echo "=============================================="
