<?php

namespace Tests\Feature;

use App\Models\Order;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    private function login(): void
    {
        $this->post('/login', ['password' => config('salade.panel_password')])->assertRedirect('/panel');
    }

    public function test_panel_requiere_clave(): void
    {
        $this->get('/panel')->assertRedirect('/login');
        $this->login();
        $this->get('/panel')->assertOk();
    }

    public function test_pedido_se_completa_leyendo_el_mensaje_pegado(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-15 09:00:00');   // martes: ese dia si hay tartas
        $this->login();
        $this->post('/pedidos', [
            'raw_text' => "Hola!\nNombre: juan pérez\nPara retirar a las 13:30",
            'items' => "2 ensalada ibérica sin tomate\ntarta de choclo",
        ])->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('Juan Pérez', $order->customer_name);
        $this->assertSame('retiro', $order->delivery_type);
        $this->assertSame('13:30', $order->scheduled_time);
        $this->assertSame('nuevo', $order->status);
        $this->assertCount(2, $order->items);
        $this->assertSame(2, $order->items[0]->quantity);
        $this->assertSame('Ensalada Ibérica', $order->items[0]->name);
        $this->assertSame('sin tomate', $order->items[0]->notes);
        $this->assertSame(7200, $order->items[0]->unit_price);
        $this->assertSame('Tarta Choclo', $order->items[1]->name);
        $this->assertSame(2 * 7200 + 6800, $order->total());
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_sin_items_escritos_lee_la_carta_del_mensaje(): void
    {
        $this->login();
        $this->post('/pedidos', ['raw_text' => 'Hola soy Ana, retiro a las 12:30. Quiero 2 ibérica y 1 wrap pollo']);

        $order = Order::with('items')->firstOrFail();
        $this->assertSame('Ana', $order->customer_name);
        $this->assertEquals(['Ensalada Ibérica' => 2, 'Wrap Pollo' => 1], $order->items->pluck('quantity', 'name')->all());   // sin importar el orden
    }

    public function test_item_fuera_de_carta_queda_sin_precio(): void
    {
        $this->login();
        $this->post('/pedidos', ['customer_name' => 'Pedro', 'items' => '1 cosa rara']);

        $item = Order::firstOrFail()->items()->firstOrFail();
        $this->assertNull($item->product_id);
        $this->assertSame(0, $item->unit_price);
    }

    public function test_actualizar_precios_no_cambia_pedidos_viejos(): void
    {
        $this->login();
        $this->post('/pedidos', ['customer_name' => 'Eva', 'items' => '1 queen']);
        $p = \App\Models\Product::where('name', 'Ensalada Queen')->firstOrFail();

        $this->post('/carta', ['prices' => [$p->id => 9000], 'active' => [$p->id => 1]]);

        $this->assertSame(9000, $p->fresh()->price);
        $this->assertSame(7500, Order::firstOrFail()->items()->firstOrFail()->unit_price);
    }

    public function test_datos_manuales_tienen_prioridad_sobre_el_mensaje(): void
    {
        $this->login();
        $this->post('/pedidos', [
            'raw_text' => 'soy Ana, retiro a las 12',
            'customer_name' => 'Ana María',
            'delivery_type' => 'envio',
            'items' => '1 tarta',
        ]);

        $order = Order::firstOrFail();
        $this->assertSame('Ana María', $order->customer_name);
        $this->assertSame('envio', $order->delivery_type);
        $this->assertSame('12:00', $order->scheduled_time);
    }

    public function test_pedido_vacio_es_rechazado(): void
    {
        $this->login();
        $this->post('/pedidos', [])->assertSessionHasErrors('customer_name');
        $this->assertSame(0, Order::count());
    }

    public function test_los_tildes_solo_marcan_platos_y_el_estado_lo_cambian_los_botones(): void
    {
        $this->login();
        $this->post('/pedidos', ['customer_name' => 'Luis', 'items' => "1 queen\n1 wrap pollo"]);
        $order = Order::with('items')->firstOrFail();
        $this->assertSame('nuevo', $order->status);

        // tildar (uno o todos) no mueve el pedido de columna
        $this->post("/items/{$order->items[0]->id}/toggle");
        $this->assertSame('nuevo', $order->fresh()->status);
        $this->assertTrue((bool) $order->items[0]->fresh()->done);
        $this->post("/items/{$order->items[1]->id}/toggle");
        $this->assertSame('nuevo', $order->fresh()->status);
        $this->post("/items/{$order->items[1]->id}/toggle");   // destildar
        $this->assertFalse((bool) $order->items[1]->fresh()->done);

        // el boton verde mueve el pedido completo
        $this->post("/pedidos/{$order->id}/estado", ['status' => 'preparando']);
        $this->assertSame('preparando', $order->fresh()->status);
        $this->post("/pedidos/{$order->id}/estado", ['status' => 'listo']);
        $this->assertSame('listo', $order->fresh()->status);

        $this->post("/pedidos/{$order->id}/estado", ['status' => 'entregado']);
        $order->refresh();
        $this->assertSame('entregado', $order->status);
        $this->assertNotNull($order->delivered_at);
    }

    public function test_tablero_muestra_resumen_de_items(): void
    {
        $this->login();
        $this->post('/pedidos', ['customer_name' => 'Eva', 'items' => '3 ensalada queen']);

        $this->get('/panel')->assertOk()->assertSee('3× Ensalada Queen')->assertSee('0/1 salieron');
    }

    public function test_ventas_suma_solo_lo_entregado(): void
    {
        $mk = function (string $status, bool $paid, int $price) {
            $o = \App\Models\Order::create([
                'customer_name' => 'X', 'delivery_type' => 'retiro', 'scheduled_time' => '13:00',
                'delivery_date' => now()->toDateString(), 'status' => $status, 'paid' => $paid,
            ]);
            $o->items()->create(['name' => 'Ensalada Ibérica', 'quantity' => 2, 'unit_price' => $price]);
        };
        $mk('entregado', true, 1000);   // 2.000 cobrado
        $mk('entregado', false, 500);   // 1.000 por cobrar
        $mk('nuevo', false, 9999);      // todavia no salio: no suma
        $mk('cancelado', false, 9999);  // cancelado: no suma

        $this->get(route('sales'))->assertRedirect(route('login'));

        $r = $this->withSession(['panel_ok' => true])->get(route('sales'));
        // Total vendido = solo lo entregado. Lo pendiente (19.998) se muestra aparte, en el aviso de "sin entregar", y no se suma.
        $r->assertOk()->assertSeeInOrder(['Total vendido', '$ 3.000'])->assertSee('$ 2.000')->assertDontSee('22.998');
    }

    public function test_ventas_estadisticas_completas(): void
    {
        $mk = function (string $date, string $time, string $type, string $hood, string $phone, int $price) {
            $o = \App\Models\Order::create([
                'customer_name' => 'Cliente '.$phone, 'phone' => $phone, 'delivery_type' => $type, 'neighborhood' => $hood ?: null,
                'scheduled_time' => $time, 'delivery_date' => $date, 'status' => 'entregado', 'paid' => true, 'source' => 'web',
            ]);
            $o->items()->create(['name' => 'Ensalada Queen', 'quantity' => 2, 'unit_price' => $price]);
        };
        $hoy = now()->toDateString();
        $mk($hoy, '13:00', 'envio', 'Centro', '3834111111', 1000);
        $mk($hoy, '13:30', 'envio', 'Centro', '3834111111', 500);
        $mk($hoy, '21:00', 'retiro', '', '3834222222', 1000);
        $mk(now()->subDays(40)->toDateString(), '13:00', 'retiro', '', '3834333333', 1000);

        $r = $this->withSession(['panel_ok' => true])->get(route('sales', ['desde' => $hoy, 'hasta' => $hoy]));
        $r->assertOk()
            ->assertSee('Resumen rápido')->assertSee('Por día de la semana')->assertSee('Horarios de entrega')
            ->assertSee('Retiro, envío y canal')->assertSee('Qué categoría vende más')->assertSee('Clientes')
            ->assertSee('Barrios con más envíos')->assertSee('Centro')->assertSee('Cobros')
            ->assertSee('Comparado con el período anterior');
    }

    public function test_alias_y_titular_se_cambian_desde_configuraciones(): void
    {
        $this->withSession(['panel_ok' => true])->post(route('settings.save'), ['alias' => 'otro.alias.nuevo', 'titular' => 'Ana Perez'])->assertSessionHasNoErrors();
        $this->withSession(['panel_ok' => true])->get(route('settings'))->assertSee('otro.alias.nuevo')->assertSee('Ana Perez');
        $this->get('/')->assertSee('otro.alias.nuevo')->assertDontSee('salade.gourmet');

        $this->withSession(['panel_ok' => true])->post(route('settings.save'), ['alias' => 'con espacios'])->assertSessionHasErrors('alias');

        $this->withSession(['panel_ok' => true])->post(route('settings.save'), ['alias' => '', 'titular' => ''])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('salade.gourmet');
    }

    public function test_cierre_de_caja_guarda_y_se_consulta(): void
    {
        $hoy = now()->toDateString();
        $mk = function (string $status, bool $paid, int $price, string $type = 'retiro') use ($hoy) {
            $o = \App\Models\Order::create([
                'customer_name' => 'Cli '.$status, 'delivery_type' => $type, 'scheduled_time' => '13:00',
                'delivery_date' => $hoy, 'status' => $status, 'paid' => $paid, 'source' => 'web',
            ]);
            $o->items()->create(['name' => 'Ensalada Queen', 'quantity' => 2, 'unit_price' => $price]);
        };
        $mk('entregado', true, 1000);           // 2.000 cobrado
        $mk('entregado', false, 500, 'envio');  // 1.000 por cobrar
        $mk('nuevo', false, 9999);              // sin entregar: no suma
        $mk('cancelado', false, 9999);

        $this->get(route('closing'))->assertRedirect(route('login'));
        $this->get(route('closings'))->assertRedirect(route('login'));
        $this->flushSession();

        $panel = $this->withSession(['panel_ok' => true]);
        $panel->get(route('closing'))->assertOk()->assertSee('Todavía no se cerró')->assertSee('sin entregar');

        $panel->post(route('closing.store'), ['fecha' => $hoy, 'notes' => 'Todo ok'])->assertSessionHasNoErrors()->assertRedirect();
        $c = \App\Models\CashClosing::firstOrFail();
        $this->assertSame(2, $c->orders_count);
        $this->assertSame(4, $c->units);
        $this->assertSame(3000, (int) $c->total);
        $this->assertSame(2000, (int) $c->paid_total);
        $this->assertSame(1000, (int) $c->pending_total);
        $this->assertSame(1, $c->open_count);
        $this->assertSame(1, $c->cancelled_count);
        $this->assertSame(4, (int) $c->items()->first()->quantity);

        // cambia un pedido despues de cerrar: el cierre guardado no se mueve y se avisa
        \App\Models\Order::where('status', 'nuevo')->update(['status' => 'entregado']);
        $panel->get(route('closing', ['fecha' => $hoy]))->assertOk()->assertSee('Caja cerrada')->assertSee('Todo ok')->assertSee('Hubo cambios');
        $this->assertSame(3000, (int) $c->fresh()->total);

        // volver a cerrar actualiza, no duplica
        $panel->post(route('closing.store'), ['fecha' => $hoy])->assertSessionHasNoErrors();
        $this->assertSame(1, \App\Models\CashClosing::count());
        $this->assertSame(2, $c->fresh()->times_closed);
        $this->assertGreaterThan(3000, (int) $c->fresh()->total);

        $panel->get(route('closings'))->assertOk()->assertSee('Cierres de caja');
        $panel->post(route('closing.store'), ['fecha' => now()->addDay()->toDateString()])->assertSessionHasErrors('fecha');
        $panel->get(route('sales'))->assertSee('Cierre de caja del día');
    }

    public function test_ticket_de_cocina_muestra_direccion_y_barrio_solo_en_envios(): void
    {
        $panel = $this->withSession(['panel_ok' => true]);
        $nuevo = fn (array $over) => \App\Models\Order::create($over + [
            'customer_name' => 'Marta', 'phone' => '3834999888', 'delivery_type' => 'envio', 'address' => 'Rivadavia 335', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'status' => 'preparando', 'notes' => 'Casa de rejas',
        ]);

        // envio con barrio: abajo de todo, direccion y al lado el barrio
        $panel->get(route('kitchen.tickets.show', $nuevo(['neighborhood' => 'Centro'])))->assertOk()
            ->assertSeeInOrder(['NOTA: Casa de rejas', 'ENVÍO A: Rivadavia 335 · Barrio Centro', 'Tel: 3834999888', 'Impreso']);
        // si el cliente ya escribio la palabra "Barrio", no se repite
        $panel->get(route('kitchen.tickets.show', $nuevo(['neighborhood' => 'Barrio Norte'])))->assertOk()
            ->assertSee('ENVÍO A: Rivadavia 335 · Barrio Norte')->assertDontSee('Barrio Barrio');
        // sin barrio: solo la direccion
        $panel->get(route('kitchen.tickets.show', $nuevo([])))->assertOk()
            ->assertSee('ENVÍO A: Rivadavia 335')->assertDontSee('· Barrio');
        // retiro: no sale
        $panel->get(route('kitchen.tickets.show', $nuevo(['delivery_type' => 'retiro', 'address' => null])))->assertOk()
            ->assertDontSee('ENVÍO A:')->assertDontSee('Tel:');
        // envio sin telefono cargado: no queda un "Tel:" vacio
        $panel->get(route('kitchen.tickets.show', $nuevo(['phone' => null])))->assertOk()
            ->assertSee('ENVÍO A: Rivadavia 335')->assertDontSee('Tel:');
    }

    public function test_ticket_de_cocina_se_imprime_una_vez_y_vuelve_a_imprimirse_al_reentrar(): void
    {
        $o = \App\Models\Order::create([
            'customer_name' => 'Marta', 'phone' => '3834999888', 'delivery_type' => 'retiro', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'status' => 'nuevo', 'notes' => 'Sin sal',
        ]);
        $o->items()->create(['name' => 'Ensalada Queen', 'quantity' => 2, 'unit_price' => 1234, 'notes' => 'sin huevo']);

        // sin sesion no se puede
        $this->get(route('kitchen.tickets.pending'))->assertRedirect(route('login'));
        $this->get(route('kitchen.tickets.show', $o))->assertRedirect(route('login'));
        $this->flushSession();

        $panel = $this->withSession(['panel_ok' => true]);

        // en "nuevo" todavia no hay nada para imprimir
        $panel->get(route('kitchen.tickets.pending'))->assertOk()->assertExactJson(['ids' => []]);

        // al pasar a cocina queda pendiente de imprimir
        $panel->post(route('orders.status', $o), ['status' => 'preparando']);
        $panel->get(route('kitchen.tickets.pending'))->assertExactJson(['ids' => [$o->id]]);

        // se "reclama" una sola vez (aunque haya dos pantallas abiertas)
        $panel->post(route('kitchen.tickets.claim', $o))->assertExactJson(['ok' => true]);
        $panel->post(route('kitchen.tickets.claim', $o))->assertExactJson(['ok' => false]);
        $panel->get(route('kitchen.tickets.pending'))->assertExactJson(['ids' => []]);
        $this->assertNotNull($o->fresh()->kitchen_printed_at);

        // el ticket (retiro): platos y notas, sin precios ni telefono
        $panel->get(route('kitchen.tickets.show', $o))->assertOk()
            ->assertSee('COCINA')->assertSee('2× Ensalada Queen')->assertSee('sin huevo')->assertSee('Sin sal')->assertSee('#'.$o->id)
            ->assertDontSee('1.234')->assertDontSee('3834999888');
        $panel->get(route('kitchen.tickets.test'))->assertOk()->assertSee('TICKET DE PRUEBA');

        // si vuelve a cocina (por ejemplo se reabre), se imprime de nuevo
        $panel->post(route('orders.status', $o), ['status' => 'listo']);
        $this->assertNotNull($o->fresh()->kitchen_printed_at);
        $panel->post(route('orders.status', $o), ['status' => 'preparando']);
        $this->assertNull($o->fresh()->kitchen_printed_at);
        $panel->get(route('kitchen.tickets.pending'))->assertExactJson(['ids' => [$o->id]]);

        // omitir: marca como impresos los que ya estaban sin imprimir
        $panel->post(route('kitchen.tickets.skip'))->assertOk();
        $panel->get(route('kitchen.tickets.pending'))->assertExactJson(['ids' => []]);

        // la pantalla de cocina trae el interruptor y el boton de reimprimir
        $panel->get(route('kitchen'))->assertOk()->assertSee('Ticket automático')->assertSee('Reimprimir ticket');
    }

    public function test_zonas_de_envio_se_editan_y_el_panel_suma_el_envio(): void
    {
        $panel = $this->withSession(['panel_ok' => true]);
        $z1 = \App\Models\DeliveryZone::where('name', 'Casco céntrico')->firstOrFail();
        $z6 = \App\Models\DeliveryZone::where('name', 'like', 'A 20 cuadras%')->firstOrFail();

        $this->flushSession();
        $this->post(route('settings.zones'), [])->assertRedirect(route('login'));
        $panel = $this->withSession(['panel_ok' => true]);

        // Configuraciones muestra las 6 zonas con sus precios
        $panel->get(route('settings'))->assertOk()->assertSee('Zonas de envío')->assertSee('Casco céntrico')->assertSee('3000', false);

        // un pedido tomado con el precio viejo
        $viejo = \App\Models\Order::create(['customer_name' => 'Viejo', 'delivery_type' => 'envio', 'address' => 'Calle 1', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'delivery_zone_id' => $z1->id, 'delivery_zone_name' => $z1->name, 'delivery_fee' => 1800]);

        // sube el precio, apaga la zona mas lejana y agrega una nueva
        $zones = \App\Models\DeliveryZone::orderBy('sort')->get()->mapWithKeys(fn ($z) => [$z->id => ['name' => $z->name, 'price' => $z->price] + ($z->id === $z6->id ? [] : ['active' => 1])])->all();
        $zones[$z1->id]['price'] = 2000;
        $panel->post(route('settings.zones'), ['zones' => $zones, 'new' => [['name' => 'Fuera de zona', 'price' => 3500], ['name' => '', 'price' => '']]])->assertSessionHasNoErrors();
        $this->assertSame(2000, $z1->fresh()->price);
        $this->assertFalse($z6->fresh()->active);
        $this->assertSame(1, \App\Models\DeliveryZone::where('name', 'Fuera de zona')->count());
        $this->assertSame(7, \App\Models\DeliveryZone::count());
        $this->assertSame(1800, $viejo->fresh()->delivery_fee);   // el pedido ya tomado no cambia

        // precio no numerico: error
        $zones[$z1->id]['price'] = 'abc';
        $panel->post(route('settings.zones'), ['zones' => $zones])->assertSessionHasErrors();

        // el panel: pedido nuevo con zona suma el envio al total
        $panel->post('/pedidos', ['customer_name' => 'Nora', 'delivery_type' => 'envio', 'address' => 'Calle 2', 'delivery_zone_id' => $z1->id, 'items' => '1 ensalada queen']);
        $o = \App\Models\Order::where('customer_name', 'Nora')->firstOrFail();
        $this->assertSame(2000, $o->delivery_fee);
        $o->load('items');
        $this->assertSame($o->itemsTotal() + 2000, $o->total());
        $panel->get(route('panel'))->assertSee('Envío · Casco céntrico')->assertSee('ya sumado al total');

        // edicion: monto manual distinto al de la zona
        $panel->put(route('orders.update', $o), ['delivery_type' => 'envio', 'delivery_zone_id' => $z1->id, 'delivery_fee' => 2750, 'address' => 'Calle 2']);
        $this->assertSame(2750, $o->fresh()->delivery_fee);

        // si pasa a retiro, el envio se quita
        $panel->put(route('orders.update', $o), ['delivery_type' => 'retiro', 'delivery_zone_id' => $z1->id, 'delivery_fee' => 2750]);
        $this->assertSame(0, $o->fresh()->delivery_fee);
        $this->assertNull($o->fresh()->delivery_zone_id);

        // Ventas: los envios cobrados se muestran aparte y estan en el total
        $viejo->update(['status' => 'entregado']);
        $viejo->items()->create(['name' => 'Ensalada Queen', 'quantity' => 1, 'unit_price' => 5000]);
        $panel->get(route('sales'))->assertOk()->assertSee('Envíos cobrados')->assertSeeInOrder(['Total vendido', '$ 6.800']);
    }

    public function test_fotos_se_gestionan_desde_configuraciones(): void
    {
        $p = \App\Models\Product::where('name', 'Ensalada Ibérica')->firstOrFail();
        $dest = public_path('uploads/carta/'.$p->photoFile());
        @unlink($dest);

        $this->get(route('settings'))->assertRedirect(route('login'));
        $this->withSession(['panel_ok' => true])->get(route('settings'))->assertOk()->assertSee('Ensalada Ibérica');

        try {
            $foto = \Illuminate\Http\UploadedFile::fake()->image('plato.jpg', 1600, 1200);
            $this->withSession(['panel_ok' => true])->post(route('settings.photo', $p), ['foto' => $foto])->assertSessionHasNoErrors();
            $this->assertFileExists($dest);
            [$w, $h] = getimagesize($dest);
            $this->assertSame([800, 800], [$w, $h]);
            $this->assertStringContainsString('uploads/carta/', (string) $p->fresh()->photoUrl());

            $this->withSession(['panel_ok' => true])->delete(route('settings.photo.delete', $p))->assertSessionHasNoErrors();
            $this->assertFileDoesNotExist($dest);

            $this->withSession(['panel_ok' => true])->post(route('settings.photo', $p), [
                'foto' => \Illuminate\Http\UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
            ])->assertSessionHasErrors('foto');
        } finally {
            @unlink($dest);
        }
    }

    public function test_telefono_del_local_se_carga_desde_configuraciones(): void
    {
        config(['salade.whatsapp' => '']);
        $order = \App\Models\Order::create([
            'customer_name' => 'Laura', 'delivery_type' => 'retiro', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'source' => 'web', 'pay_at_shop' => true,
        ]);
        $order->items()->create(['name' => 'Wrap Pollo', 'quantity' => 1, 'unit_price' => 7000]);
        $gracias = \Illuminate\Support\Facades\URL::signedRoute('gracias', ['order' => $order->id]);

        $this->get($gracias)->assertOk()->assertDontSee('wa.me/');   // sin numero, sin boton

        $panel = $this->withSession(['panel_ok' => true]);
        $panel->post(route('settings.save'), ['whatsapp' => '383 4 123456'])->assertSessionHasNoErrors();
        $this->assertSame('5493834123456', \App\Models\Setting::shopWhatsapp());
        $this->get($gracias)->assertOk()->assertSee('wa.me/5493834123456');

        $panel->post(route('settings.save'), ['whatsapp' => '12'])->assertSessionHasErrors('whatsapp');
        $this->flushSession();
        $this->post(route('settings.save'), ['whatsapp' => '1'])->assertRedirect(route('login'));
    }

    public function test_ubicacion_se_muestra_en_gracias_solo_para_retiro_y_se_edita(): void
    {
        config(['salade.maps_url' => 'https://maps.app.goo.gl/TaZvEYTFaJjMqwRr9']);
        $mk = fn (string $tipo) => \App\Models\Order::create([
            'customer_name' => 'Laura', 'delivery_type' => $tipo, 'address' => $tipo === 'envio' ? 'Calle 1' : null,
            'scheduled_time' => '13:00', 'delivery_date' => now()->toDateString(), 'source' => 'web',
        ]);
        $url = fn ($o) => \Illuminate\Support\Facades\URL::signedRoute('gracias', ['order' => $o->id]);

        $this->get($url($mk('retiro')))->assertOk()->assertSee('Abrir en Google Maps')->assertSee('maps.app.goo.gl/TaZvEYTFaJjMqwRr9');
        $this->get($url($mk('envio')))->assertOk()->assertDontSee('Abrir en Google Maps');

        $panel = $this->withSession(['panel_ok' => true]);
        $panel->post(route('settings.save'), ['maps_url' => 'http://inseguro.com'])->assertSessionHasErrors('maps_url');
        $panel->post(route('settings.save'), ['maps_url' => 'https://maps.app.goo.gl/OTRO'])->assertSessionHasNoErrors();
        $this->get($url($mk('retiro')))->assertSee('maps.app.goo.gl/OTRO');
    }

    public function test_marcar_pagado_con_un_click_y_etiquetas_de_comprobante(): void
    {
        $o = \App\Models\Order::create([
            'customer_name' => 'Laura', 'delivery_type' => 'retiro', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'source' => 'web',
        ]);
        $panel = $this->withSession(['panel_ok' => true]);
        $panel->get(route('panel'))->assertSee('Falta comprobante');

        $o->update(['receipt_path' => 'comprobantes/x.jpg', 'receipt_at' => now()]);
        $panel->get(route('panel'))->assertSee('🔍 Comprobante')->assertDontSee('Falta comprobante');

        $panel->post(route('orders.paid', $o))->assertRedirect();
        $this->assertTrue($o->fresh()->paid);
        $panel->get(route('panel'))->assertSee('Pagado')->assertSee('🔍 Comprobante');
    }

    public function test_estado_informa_el_ultimo_comprobante_para_avisar(): void
    {
        $panel = $this->withSession(['panel_ok' => true]);
        $panel->getJson(route('panel.estado'))->assertOk()->assertJson(['receipt' => null]);

        $o = \App\Models\Order::create(['customer_name' => 'Laura', 'delivery_date' => now()->toDateString(), 'source' => 'web',
            'receipt_path' => 'comprobantes/x.jpg', 'receipt_at' => now()]);
        $panel->getJson(route('panel.estado'))->assertJson(['receipt_id' => $o->id])->assertJsonPath('receipt_who', '#'.$o->id.' · Laura');
    }

    public function test_comprobante_se_puede_ver_y_descargar_solo_en_el_panel(): void
    {
        \Illuminate\Support\Facades\Storage::disk('local')->put('comprobantes/t.png', 'x');
        $o = \App\Models\Order::create(['customer_name' => 'Laura', 'delivery_date' => now()->toDateString(), 'source' => 'web',
            'receipt_path' => 'comprobantes/t.png', 'receipt_at' => now()]);

        $this->get(route('orders.receipt', $o))->assertRedirect();   // sin clave no se ve
        $panel = $this->withSession(['panel_ok' => true]);
        $panel->get(route('orders.receipt', $o))->assertOk();
        $panel->get(route('orders.receipt', ['order' => $o, 'descargar' => 1]))->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=comprobante-pedido-'.$o->id.'.png');
        \Illuminate\Support\Facades\Storage::disk('local')->delete('comprobantes/t.png');
    }

    public function test_busqueda_libre_por_nombre_telefono_id_plato_y_fecha(): void
    {
        $a = \App\Models\Order::create(['customer_name' => 'Gabriel Gomez', 'phone' => '383 4 269222', 'address' => 'Waldino Correa 372',
            'delivery_type' => 'envio', 'delivery_date' => '2026-12-15', 'source' => 'web']);
        $a->items()->create(['name' => 'Ensalada Queen', 'quantity' => 1, 'notes' => 'sin huevo']);
        $b = \App\Models\Order::create(['customer_name' => 'Jose Perez', 'phone' => '3834111111', 'delivery_type' => 'retiro',
            'delivery_date' => '2026-12-18', 'source' => 'manual']);

        $panel = $this->withSession(['panel_ok' => true]);
        $ids = fn (string $q) => collect($panel->getJson(route('panel.search', ['q' => $q]))->assertOk()->json('results'))->pluck('id')->all();

        $this->assertSame([$a->id], $ids('gabriel'));
        $this->assertSame([$a->id], $ids('gomez gabriel'));          // varias palabras, cualquier orden
        $this->assertSame([$a->id], $ids('269222'));                 // telefono (ignora espacios)
        $this->assertSame([$b->id], $ids('#'.$b->id));               // numero de pedido
        $this->assertSame([$a->id], $ids('queen'));                  // plato
        $this->assertSame([$a->id], $ids('waldino'));                // direccion
        $this->assertSame([$b->id], $ids('18/12'));                  // fecha
        $this->assertSame([], $ids('zzzzz'));
        $this->flushSession();
        $this->get(route('panel.search', ['q' => 'x']))->assertRedirect();   // sin clave no
    }

    public function test_el_pedido_mas_nuevo_aparece_arriba_en_el_tablero(): void
    {
        $mk = fn (string $n, string $h) => \App\Models\Order::create(['customer_name' => $n, 'scheduled_time' => $h,
            'delivery_date' => now()->toDateString(), 'source' => 'manual']);
        $mk('Primero', '12:00'); $mk('Segundo', '21:00'); $mk('Tercero', '11:30');

        $this->withSession(['panel_ok' => true])->get(route('panel'))
            ->assertSeeInOrder(['Tercero', 'Segundo', 'Primero']);
    }

    public function test_pantalla_de_cocina_privada_solo_en_cocina_sin_precios(): void
    {
        config(['salade.panel_password' => 'clave-test']);
        $url = '/'.config('salade.kitchen_path');
        $mk = fn (string $n, string $st) => \App\Models\Order::create(['customer_name' => $n, 'status' => $st, 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'source' => 'manual']);
        $mk('Pendiente Pepe', 'nuevo')->items()->create(['name' => 'Ensalada Blue', 'quantity' => 2]);
        $mk('Cocinando Ana', 'preparando');
        $mk('Lista Luz', 'listo');
        $mk('Entregado Eva', 'entregado');

        // sin clave: va al login y despues del login vuelve a la cocina
        $this->get($url)->assertRedirect(route('login'));
        $this->post('/login', ['password' => 'clave-test'])->assertRedirect($url);

        $this->get($url)->assertOk()->assertSee('Cocinando Ana')
            ->assertDontSee('Pendiente Pepe')->assertDontSee('Lista Luz')->assertDontSee('Entregado Eva')
            ->assertDontSee('Ventas')->assertDontSee('Configuraciones');
    }

    public function test_pedido_atrasado_entregado_hoy_aparece_en_entregados(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-16 10:00:00');
        $o = Order::create(['customer_name' => 'Atrasado Ana', 'status' => 'listo', 'scheduled_time' => '21:30',
            'delivery_date' => '2026-12-15', 'source' => 'manual']);
        $panel = $this->withSession(['panel_ok' => true]);
        $panel->get(route('panel'))->assertSee('Atrasado Ana');          // sigue pendiente de entregar: se ve hoy

        $panel->post(route('orders.status', $o), ['status' => 'entregado'])->assertRedirect();
        $this->assertNotNull($o->fresh()->delivered_at);
        $panel->get(route('panel'))->assertSee('Atrasado Ana');          // y queda en Entregados, no desaparece
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_boton_pedido_listo_de_cocina_se_habilita_solo_con_todos_los_platos_tildados(): void
    {
        $o = Order::create(['customer_name' => 'Ana', 'status' => 'preparando', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'source' => 'manual']);
        $a = $o->items()->create(['name' => 'Ensalada Queen', 'quantity' => 1, 'unit_price' => 1]);
        $b = $o->items()->create(['name' => 'Ensalada Blue', 'quantity' => 1, 'unit_price' => 1]);
        $url = '/'.config('salade.kitchen_path');
        $cocina = $this->withSession(['panel_ok' => true]);

        $cocina->get($url)->assertOk()->assertSee('Tildá todos los platos para habilitarlo');
        $a->update(['done' => true]); $b->update(['done' => true]);
        $cocina->get($url)->assertOk()->assertDontSee('Tildá todos los platos para habilitarlo');
    }

    public function test_entregados_el_ultimo_entregado_queda_arriba(): void
    {
        $mk = fn (string $n) => Order::create(['customer_name' => $n, 'status' => 'listo', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'source' => 'manual']);
        $uno = $mk('Primero Entregado'); $dos = $mk('Segundo Entregado');
        $panel = $this->withSession(['panel_ok' => true]);

        \Illuminate\Support\Carbon::setTestNow(now()->setTime(12, 0));
        $panel->post(route('orders.status', $dos), ['status' => 'entregado']);   // se entrega primero aunque tenga id mayor
        \Illuminate\Support\Carbon::setTestNow(now()->setTime(12, 30));
        $panel->post(route('orders.status', $uno), ['status' => 'entregado']);   // se entrega despues: va arriba

        $panel->get(route('panel'))->assertSeeInOrder(['Primero Entregado', 'Segundo Entregado']);
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_entregados_muestran_direccion_y_barrio_y_el_resto_se_despliega(): void
    {
        Order::create(['customer_name' => 'Entregada Eva', 'status' => 'entregado', 'delivery_type' => 'envio', 'address' => 'Calle Falsa 123',
            'neighborhood' => 'Centro', 'scheduled_time' => '13:00', 'delivery_date' => now()->toDateString(), 'delivered_at' => now(), 'source' => 'manual']);
        Order::create(['customer_name' => 'Pendiente Pia', 'status' => 'nuevo', 'delivery_type' => 'retiro', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'source' => 'manual']);

        $html = $this->withSession(['panel_ok' => true])->get(route('panel'))->assertOk()->assertSee('Calle Falsa 123')->assertSee('Barrio Centro')->getContent();
        $this->assertSame(1, substr_count($html, 'class="more"'));   // solo la tarjeta entregada se pliega
    }

    public function test_pedido_nuevo_con_botones_mas_menos_toma_precios_de_la_carta(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-15 09:00:00');   // martes
        $this->login();
        $queen = \App\Models\Product::where('name', 'like', '%queen%')->firstOrFail();
        $wrap = \App\Models\Product::where('category', 'wrap')->firstOrFail();
        $zona = \App\Models\DeliveryZone::where('active', true)->orderBy('sort')->firstOrFail();

        // el formulario muestra productos con + / - y la zona
        $this->get('/panel')->assertOk()->assertSee('name="qty['.$queen->id.']"', false)->assertSee('1 · ¿Qué pidió?');

        $this->post('/pedidos', [
            'customer_name' => 'Marta',
            'qty' => [$queen->id => 2, $wrap->id => 1, 999999 => 3, 0 => 0],   // id inexistente y cantidad 0 se ignoran
            'notes' => 'sin tomate',
            'delivery_type' => 'envio',
            'address' => 'Calle 5',
            'delivery_zone_id' => $zona->id,
            'delivery_fee' => '',
            'delivery_date' => '2026-12-15',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $o = Order::with('items')->where('customer_name', 'Marta')->firstOrFail();
        $this->assertCount(2, $o->items);
        $this->assertSame('sin tomate', $o->notes);
        $this->assertSame(2 * $queen->price + $wrap->price + $zona->price, $o->total());

        // solo con productos (sin nombre ni mensaje) tambien se puede guardar
        $this->post('/pedidos', ['qty' => [$wrap->id => 1]])->assertSessionHasNoErrors();
        // sin nada: pide nombre
        $this->post('/pedidos', ['qty' => [$wrap->id => 0]])->assertSessionHasErrors('customer_name');
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_configuraciones_guarda_radio_de_zonas_y_centro_del_mapa(): void
    {
        $this->login();
        $z = \App\Models\DeliveryZone::orderBy('sort')->first();
        $zones = \App\Models\DeliveryZone::orderBy('sort')->get()->mapWithKeys(fn ($x) => [$x->id => ['name' => $x->name, 'price' => $x->price, 'active' => 1] + ($x->id === $z->id ? ['radius_m' => 600] : [])])->all();

        $this->post(route('settings.zones'), ['zones' => $zones, 'map_enabled' => '1', 'map_lat' => '-28.47', 'map_lng' => '-65.78'])->assertSessionHasNoErrors();
        $this->assertSame(600, $z->fresh()->radius_m);
        $this->assertTrue(\App\Models\Setting::deliveryMap()['enabled']);
        $this->assertEquals(-28.47, \App\Models\Setting::deliveryMap()['lat']);
        $this->get(route('settings'))->assertOk()->assertSee('Mapa de envíos')->assertSee('id="cfgMap"', false);

        // radio invalido
        $zones[$z->id]['radius_m'] = 'abc';
        $this->post(route('settings.zones'), ['zones' => $zones])->assertSessionHasErrors();

        // sin radios, el mapa no se puede prender
        foreach ($zones as $id => $row) { unset($zones[$id]['radius_m']); }
        $this->post(route('settings.zones'), ['zones' => $zones, 'map_enabled' => '1'])->assertSessionHas('warn');
        $this->assertFalse(\App\Models\Setting::deliveryMap()['enabled']);
    }

    public function test_ventas_muestra_el_total_de_retiro_y_envio_y_de_cada_canal(): void
    {
        $venta = function (?string $tipo, string $canal, int $precio, int $envio = 0) {
            $o = Order::create(['customer_name' => 'X', 'delivery_type' => $tipo, 'delivery_date' => today()->toDateString(),
                'source' => $canal, 'status' => 'entregado', 'delivery_fee' => $envio]);
            $o->items()->create(['name' => 'Ensalada Queen', 'quantity' => 1, 'unit_price' => $precio]);
        };
        $venta('retiro', 'web', 10000);
        $venta('envio', 'web', 7000, 2000);
        $venta('envio', 'manual', 5000);

        // retiro 1 + envio 2 = 3 pedidos y $ 24.000; carta 2 + a mano 1 = los mismos 3
        $fila = '<tr class="vtotal"><td>Total</td><td>3</td><td>$ 24.000</td><td>$ 8.000</td></tr>';
        $html = $this->withSession(['panel_ok' => true])->get(route('sales'))->assertOk()
            ->assertSeeInOrder(['Cómo se entregó', 'Retiro por el local', 'Envío a domicilio', 'Por dónde entró', 'Desde la carta web'])
            ->assertDontSee('Sin definir')->getContent();
        $this->assertSame(2, substr_count($html, $fila));

        // un pedido sin tipo elegido no queda afuera del total
        $venta(null, 'manual', 1000);
        $this->get(route('sales'))->assertSee('Sin definir')->assertSee('<tr class="vtotal"><td>Total</td><td>4</td><td>$ 25.000</td>', false);
    }

    public function test_ventas_muestra_cinco_barrios_y_el_resto_se_despliega(): void
    {
        $envio = fn (string $barrio) => Order::create(['customer_name' => 'X', 'delivery_type' => 'envio', 'address' => 'Calle 1', 'neighborhood' => $barrio,
            'delivery_date' => today()->toDateString(), 'source' => 'web', 'status' => 'entregado']);
        foreach (range(1, 5) as $n) {
            $envio('Zona '.$n);
            $envio('Zona '.$n);
        }
        $panel = $this->withSession(['panel_ok' => true]);
        $panel->get(route('sales'))->assertOk()->assertSee('Zona 5')->assertDontSee('Ver más barrios');   // con 5 no hace falta el boton

        $envio('Barrio Lejano');
        $envio('Barrio Remoto');
        $html = $panel->get(route('sales'))->assertOk()->assertSee('Ver más barrios (2)')->getContent();
        [$visible, $oculto] = explode('<details class="vmore">', $html, 2);
        $this->assertStringContainsString('Zona 1', $visible);
        $this->assertStringNotContainsString('Barrio Lejano', $visible);
        $this->assertStringContainsString('Barrio Lejano', $oculto);
        $this->assertStringContainsString('Barrio Remoto', $oculto);
    }

    public function test_panel_marca_paga_en_el_local(): void
    {
        $this->login();
        $o = Order::create(['customer_name' => 'Rita', 'delivery_type' => 'retiro', 'delivery_date' => today()->toDateString(), 'source' => 'web', 'status' => 'nuevo', 'pay_at_shop' => true]);
        $this->get('/panel')->assertOk()->assertSee('Paga en el local')->assertDontSee('Falta comprobante');
        $o->update(['delivery_type' => 'envio']);
        $this->get('/panel')->assertSee('Paga al recibir');
        $o->update(['paid' => true]);
        $this->get('/panel')->assertSee('Pagado')->assertDontSee('Paga al recibir')->assertDontSee('Paga en el local');
    }
}
