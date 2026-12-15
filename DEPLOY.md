# Salade Gourmet — subir a producción (VPS con Docker)

Mismo esquema que **StokPOS** y **control-soft**:

```
Internet ──HTTPS──> nginx-proxy (/opt/docker/nginx-proxy)
                       │  proxy_pass http://172.17.0.1:9021
                       ▼
                 salade_nginx (nginx:1.27-alpine) ──fastcgi──> salade_app (PHP 8.3-FPM)
                                                                    │ red mysql_default
                                                                    ▼
                                                           MySQL compartido ("mysql")
```

| | stokpos | **salade (este)** |
|---|---|---|
| Carpeta | `/opt/docker/stokpos` | `/opt/docker/salade` |
| Contenedores | `stokpos_app`, `stokpos_nginx` | `salade_app`, `salade_nginx` |
| Puerto interno | `9013` | `9021` (solo en `172.17.0.1`) |
| Base | `stokpos` | `salade` |
| Frontend a compilar | Vite | **ninguno** (CSS/JS van dentro de las vistas) |

Antes de empezar, comprobá que el puerto 9021 esté libre: `ss -tlnp | grep 9021` (si está ocupado, cambialo en `docker-compose.yml`, `deploy.sh` y `deploy/nginx-proxy/salade.conf`).

## Primera vez

### 1. Subir el código a un repositorio (desde la PC)
```bash
cd C:\laragon\www\salad
git add .
git commit -m "Salade Gourmet"
git remote add origin <URL-del-repo>
git push -u origin main
```
No se suben `vendor/`, `.env` ni los comprobantes (están en `.gitignore`).

### 2. Base de datos en el MySQL compartido
```bash
docker exec -it mysql mysql -uroot -p
```
```sql
CREATE DATABASE salade CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'salade'@'%' IDENTIFIED BY 'UNA_CLAVE_LARGA';
GRANT ALL PRIVILEGES ON salade.* TO 'salade'@'%';
FLUSH PRIVILEGES;
```

### 3. Clonar y configurar
```bash
cd /opt/docker
git clone <URL-del-repo> salade
cd salade
chmod +x deploy.sh backup.sh docker/entrypoint.sh
./deploy.sh            # la primera vez solo crea el .env y se detiene
nano .env              # APP_URL, DB_PASSWORD, PANEL_PASSWORD, SHOP_WHATSAPP
./deploy.sh            # ahora sí: build, composer, tablas, carta, caches
```
`deploy.sh` no arranca si `PANEL_PASSWORD` sigue siendo la de ejemplo: el panel queda en internet.

### 4. Dominio con HTTPS en el nginx-proxy
```bash
cp deploy/nginx-proxy/salade.conf /opt/docker/nginx-proxy/conf.d/salade.conf
nano /opt/docker/nginx-proxy/conf.d/salade.conf      # server_name = tu subdominio
cd /opt/docker/nginx-proxy
docker compose exec nginx-proxy nginx -t && docker compose exec nginx-proxy nginx -s reload
```
Después creá el registro DNS (igual que con los otros sitios). El sitio tiene que abrir con **https** (la cookie de sesión es segura).

### 5. Fotos de la carta
Las fotos viven en `public/img/carta/` y van en el repositorio, así que ya están. Para agregar una nueva: subirla con el nombre del producto (`ensalada-iberica.jpg`), `git push` y `./deploy.sh`.

### 6. Backups todas las noches
```bash
crontab -e
45 3 * * * /opt/docker/salade/backup.sh >> /opt/docker/salade/backups/backup.log 2>&1
```

## Actualizar
```bash
cd /opt/docker/salade && ./deploy.sh
```
Qué hace: baja el código (`git pull --ff-only`), reconstruye la imagen, `composer install`, y **solo si hay novedades** corre las migraciones y los seeders nuevos (con backup de la base antes). Después rearma los caches, prueba `/up` y la carta, y deja todo en `deploy.log`. Mientras migra, el sitio muestra "en mantenimiento" unos segundos. Si algo falla, imprime el comando para volver al código anterior.

**Seeders nuevos:** para cargar datos nuevos (ej. productos nuevos) creá una clase nueva en `database/seeders/` (ej. `NuevosProductosSeeder`, idempotente). En el próximo deploy corre **una sola vez**; queda anotada en la tabla `seeder_runs`. El `ProductSeeder` nunca pisa precios ni "activo" cambiados desde el panel.

Opciones: `./deploy.sh --no-pull` (despliega lo que hay) y `./deploy.sh --branch dev`.

## Comandos útiles
```bash
docker compose ps
docker compose logs -f --tail=100
tail -f storage/logs/laravel-*.log
docker compose exec salade_app php artisan tinker
./backup.sh
```

## Nunca
- `docker compose down -v` ni `docker volume prune`.
- `php artisan migrate:fresh` / `db:wipe` en producción (borran todos los pedidos).
- `php artisan db:seed` suelto (pisa los precios del panel).
- `APP_DEBUG=true` en producción.
