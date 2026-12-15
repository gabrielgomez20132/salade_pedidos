# Salade Gourmet · Carta digital + registro de pedidos (Laravel 13 + MySQL)

Sin costos mensuales ni servicios externos.

- **Carta pública** (`/`): el cliente elige los platos, los configura (base arroz/fideo, quitar ingredientes, aclaraciones), indica retiro o envío, día y horario, y confirma. Al terminar se le abre WhatsApp con el resumen para enviarlo al número del comercio.
- **Panel del personal** (`/panel`): el pedido aparece solo, con sonido. Se controla lo que sale de cocina y lo que se entregó. También se pueden cargar a mano los pedidos que llegan por WhatsApp.

## Instalación (Laragon con Apache/Nginx y MySQL iniciados)
1. Doble clic en `instalar.bat`.
2. Si ya habías instalado una versión anterior: `php artisan migrate:fresh --seed` (la base cambió; carga también la carta).
3. En `.env` completar `SHOP_WHATSAPP` con el número del comercio, solo dígitos y con código de país. Ej. celular de Catamarca: `5493834123456` (54 + 9 + código de área sin 0 + número sin 15). Cambiar también `PANEL_PASSWORD`.
4. Carta para clientes: `http://salad.test/` · Panel: `http://salad.test/panel` (clave por defecto `salade2026`).
5. Tests: `php artisan test`

## Para que los clientes entren desde su celular
Laragon solo está en tu PC. Para publicarla hace falta un hosting con PHP y MySQL, o un túnel temporal (menú Laragon → Share) para probar. Después se pone el link o un QR en el local y en el perfil de WhatsApp.

## Reglas que aplica la carta
Lunes a viernes; horarios cada 30 min de 11:00 a 14:30 y de 19:00 a 22:00; tartas solo martes y jueves; el envío exige dirección. Los precios y opciones se validan en el servidor, no se pueden alterar desde el navegador.

## Uso del panel
1. Los pedidos de la carta llegan marcados *Carta web*. Los de WhatsApp se cargan con **➕ Nuevo pedido** pegando el mensaje.
2. **Cocina:** tildar cada ítem cuando sale; al salir todos, el pedido pasa a *Listo*.
3. **Entrega:** *Retirado por el cliente* o *Despachado*, con la hora registrada.
4. Arriba: total del día, cobrado y por cobrar, y cuántos de cada plato salieron. **Carta y precios** edita los precios.
