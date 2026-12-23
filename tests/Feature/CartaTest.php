<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CartaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        config(['salade.whatsapp' => '5493834123456']);
    }

    private function payload(array $cart, array $over = []): array
    {
        return $over + [
            'customer_name' => 'Laura Gómez',
            'phone' => '3834123456',
            'delivery_type' => 'retiro',
            'delivery_date' => now()->next(Carbon::WEDNESDAY)->toDateString(),
            'scheduled_time' => '13:00',
            'cart' => json_encode($cart),
        ];
    }

    private function id(string $name): int
    {
        return Product::where('name', $name)->firstOrFail()->id;
    }

    public function test_la_carta_publica_muestra_productos_y_no_el_plan(): void
    {
        $res = $this->get('/')->assertOk();
        $res->assertSee('Ibérica', false)->assertSee('Wrap Pollo', false);
        $res->assertDontSee('Plan mensual');
    }

    public function test_pedido_de_la_carta_se_guarda_con_precios_del_servidor(): void
    {
        $res = $this->post('/pedido', $this->payload([
            ['pid' => $this->id('Ensalada Ibérica'), 'qty' => 2, 'choices' => ['Base' => 'Fideo'], 'removed' => ['Maní'], 'note' => 'poco aderezo', 'price' => 1],
            ['pid' => $this->id('Wrap Pollo'), 'qty' => 1],
        ]));

        $order = Order::with('items')->firstOrFail();
        $res->assertRedirect();
        $this->assertSame('web', $order->source);
        $this->assertSame('nuevo', $order->status);
        $this->assertSame('13:00', $order->scheduled_time);
        $this->assertSame('Fideo · sin maní · poco aderezo', $order->items[0]->notes);
        $this->assertSame(7200, $order->items[0]->unit_price);      // el "price":1 del navegador se ignora
        $this->assertSame(2 * 7200 + 7400, $order->total());
    }

    public function test_pagina_de_gracias_requiere_url_firmada_y_arma_el_link_de_whatsapp(): void
    {
        $res = $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Queen'), 'qty' => 1]]));
        $url = $res->headers->get('Location');

        // el boton de consultas por WhatsApp aparece cuando ya hay forma de pago (aca: pago en el local)
        Order::firstOrFail()->update(['pay_at_shop' => true]);
        $this->get($url)->assertOk()->assertSee('https://wa.me/5493834123456?text=', false);
        $id = Order::firstOrFail()->id;
        $this->get("/gracias/{$id}")->assertForbidden();
    }

    public function test_gracias_orden_de_secciones_y_mensaje_final_una_sola_vez(): void
    {
        $res = $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Queen'), 'qty' => 1]]));
        $html = $this->get($res->headers->get('Location'))->assertOk()->getContent();

        // el agradecimiento aparece una sola vez y al final
        $this->assertSame(1, substr_count($html, 'Muchas gracias por elegir'));
        // orden: total -> pago por transferencia -> mensaje final
        $this->assertTrue(strpos($html, 'Total') < strpos($html, 'Pago por transferencia'));
        $this->assertTrue(strpos($html, 'Pago por transferencia') < strpos($html, 'Muchas gracias por elegir'));
        // el "Ultimo paso" quedo desactivado
        $this->assertStringNotContainsString('Último paso', $html);
        // alias con boton para copiar
        $this->assertSame(1, substr_count($html, 'id="copyAlias"'));
    }

    public function test_consultas_por_whatsapp_solo_con_comprobante_o_pago_en_el_local(): void
    {
        $res = $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Queen'), 'qty' => 1]]));
        $url = $res->headers->get('Location');
        $o = Order::firstOrFail();

        // recien hecho el pedido: todavia no hay consultas, pero si la opcion de pagar en el local
        $this->get($url)->assertOk()->assertDontSee('Consultanos por WhatsApp')->assertSee('¿Cómo vas a pagar?')->assertSee('Pago por transferencia')->assertSee('Voy a pagar en el local');

        // elige pagar en el local: queda anotado y aparecen las consultas
        $this->post(\Illuminate\Support\Facades\URL::signedRoute('gracias.pago', ['order' => $o->id]), ['metodo' => 'local'])->assertRedirect();
        $this->assertTrue($o->fresh()->pay_at_shop);
        $page = $this->get($url)->assertOk()->assertSee('pagás en el local', false)->assertSee('Consultanos por WhatsApp')->assertSee('alguna duda sobre tu pedido');
        $this->assertStringContainsString('consulta%20sobre%20mi%20pedido', $page->getContent());

        // se arrepiente: vuelve a transferencia y las consultas se ocultan
        $this->post(\Illuminate\Support\Facades\URL::signedRoute('gracias.pago', ['order' => $o->id]), ['metodo' => 'transferencia']);
        $this->assertFalse($o->fresh()->pay_at_shop);
        $this->get($url)->assertDontSee('Consultanos por WhatsApp');

        // con comprobante subido tambien aparecen, y ya no ofrece pagar en el local
        $o->update(['receipt_path' => 'comprobantes/x.jpg']);
        $this->get($url)->assertSee('Consultanos por WhatsApp')->assertDontSee('Voy a pagar en el local');
        $this->post(\Illuminate\Support\Facades\URL::signedRoute('gracias.pago', ['order' => $o->id]), ['metodo' => 'local']);
        $this->assertFalse($o->fresh()->pay_at_shop);   // con comprobante no se puede cambiar a "pago en el local"
    }

    public function test_pago_al_recibir_tambien_para_envio(): void
    {
        $res = $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Queen'), 'qty' => 1]], ['delivery_type' => 'envio', 'address' => 'Calle 1', 'delivery_zone_id' => \App\Models\DeliveryZone::firstOrFail()->id]));
        $o = Order::firstOrFail();
        $url = $res->headers->get('Location');

        // con envio tambien se elige: transferencia o pagar al recibir
        $this->get($url)->assertOk()->assertSee('¿Cómo vas a pagar?')->assertSee('Pago por transferencia')->assertSee('Pago al recibir el pedido')->assertDontSee('Voy a pagar en el local');
        $this->post(\Illuminate\Support\Facades\URL::signedRoute('gracias.pago', ['order' => $o->id]), ['metodo' => 'local'])->assertRedirect();
        $this->assertTrue($o->fresh()->pay_at_shop);
        $this->get($url)->assertSee('pagás al recibir', false)->assertSee('Consultanos por WhatsApp');

        // un valor inventado se rechaza
        $this->post(\Illuminate\Support\Facades\URL::signedRoute('gracias.pago', ['order' => $o->id]), ['metodo' => 'xx'])->assertSessionHasErrors('metodo');
    }

    public function test_envio_suma_el_costo_de_la_zona_y_lo_define_el_servidor(): void
    {
        $zona = \App\Models\DeliveryZone::where('name', 'Casco céntrico')->firstOrFail();
        $this->assertSame(1800, $zona->price);
        $cart = [['pid' => $this->id('Ensalada Queen'), 'qty' => 1]];

        // la carta ofrece las zonas con su precio
        $this->get('/')->assertSee('Casco céntrico')->assertSee('1.800', false)->assertSee('A 20 cuadras');

        // envio sin zona: error
        $this->post('/pedido', $this->payload($cart, ['delivery_type' => 'envio', 'address' => 'Calle 1']))->assertSessionHasErrors('delivery_zone_id');
        $this->assertSame(0, Order::count());

        // envio con zona: el costo sale del servidor (el "delivery_fee" del navegador se ignora)
        $res = $this->post('/pedido', $this->payload($cart, ['delivery_type' => 'envio', 'address' => 'Calle 1', 'delivery_zone_id' => $zona->id, 'delivery_fee' => 1]));
        $res->assertRedirect();
        $o = Order::with('items')->firstOrFail();
        $this->assertSame(1800, $o->delivery_fee);
        $this->assertSame('Casco céntrico', $o->delivery_zone_name);
        $this->assertSame($o->itemsTotal() + 1800, $o->total());

        $page = $this->get($res->headers->get('Location'))->assertOk();
        $page->assertSee('Envío')->assertSee('El total ya incluye el costo de envío');
        $page->assertSee('Casco céntrico');
    }

    public function test_retiro_ignora_la_zona_y_no_cobra_envio(): void
    {
        $zona = \App\Models\DeliveryZone::firstOrFail();
        $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Queen'), 'qty' => 1]], ['delivery_zone_id' => $zona->id]))->assertRedirect();
        $o = Order::firstOrFail();
        $this->assertSame(0, $o->delivery_fee);
        $this->assertNull($o->delivery_zone_id);
    }

    public function test_zona_desactivada_no_se_puede_elegir(): void
    {
        $zona = \App\Models\DeliveryZone::firstOrFail();
        $zona->update(['active' => false]);
        $this->get('/')->assertDontSee($zona->name);
        $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Queen'), 'qty' => 1]], ['delivery_type' => 'envio', 'address' => 'Calle 1', 'delivery_zone_id' => $zona->id]))
            ->assertSessionHasErrors('delivery_zone_id');
    }

    public function test_envio_exige_direccion(): void
    {
        $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Queen'), 'qty' => 1]], ['delivery_type' => 'envio']))
            ->assertSessionHasErrors('address');
        $this->assertSame(0, Order::count());
    }

    public function test_no_se_atiende_fin_de_semana_ni_fuera_de_horario(): void
    {
        $cart = [['pid' => $this->id('Ensalada Queen'), 'qty' => 1]];

        $this->post('/pedido', $this->payload($cart, ['delivery_date' => now()->next(Carbon::SATURDAY)->toDateString()]))
            ->assertSessionHasErrors('delivery_date');
        $this->post('/pedido', $this->payload($cart, ['scheduled_time' => '16:00']))
            ->assertSessionHasErrors('scheduled_time');
        $this->assertSame(0, Order::count());
    }

    public function test_tartas_solo_martes_y_jueves(): void
    {
        $cart = [['pid' => $this->id('Tarta Choclo'), 'qty' => 1]];

        $this->post('/pedido', $this->payload($cart)) // miércoles
            ->assertSessionHasErrors('cart');
        $this->post('/pedido', $this->payload($cart, ['delivery_date' => now()->next(Carbon::TUESDAY)->toDateString()]))
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());
    }

    public function test_ingredientes_u_opciones_inventados_son_rechazados(): void
    {
        $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Queen'), 'qty' => 1, 'removed' => ['Caviar']]]))
            ->assertSessionHasErrors('cart');
        $this->post('/pedido', $this->payload([['pid' => $this->id('Ensalada Ibérica'), 'qty' => 1, 'choices' => ['Base' => 'Quinoa']]]))
            ->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
    }

    public function test_productos_sin_precio_o_planes_no_se_pueden_pedir(): void
    {
        $this->post('/pedido', $this->payload([['pid' => $this->id('Jugo natural'), 'qty' => 1]]))->assertSessionHasErrors('cart');
        $this->post('/pedido', $this->payload([['pid' => $this->id('Plan mensual - retira por el local'), 'qty' => 1]]))->assertSessionHasErrors('cart');
    }

    public function test_cliente_sube_comprobante_y_solo_el_panel_lo_ve(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $order = Order::create([
            'customer_name' => 'Laura', 'delivery_type' => 'retiro', 'scheduled_time' => '13:00',
            'delivery_date' => now()->toDateString(), 'source' => 'web',
        ]);

        $url = \Illuminate\Support\Facades\URL::signedRoute('gracias.comprobante', ['order' => $order->id]);
        $this->post($url, ['comprobante' => \Illuminate\Http\UploadedFile::fake()->image('captura.jpg')])->assertRedirect();
        $this->assertNotNull($order->fresh()->receipt_path);

        // sin firma no se puede subir
        $this->post('/gracias/'.$order->id.'/comprobante', ['comprobante' => \Illuminate\Http\UploadedFile::fake()->image('x.jpg')])->assertStatus(403);
        // un archivo que no es imagen/PDF se rechaza
        $this->post($url, ['comprobante' => \Illuminate\Http\UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('comprobante');

        // el comprobante solo se ve con sesión del panel
        $this->get(route('orders.receipt', $order))->assertRedirect(route('login'));
        $this->withSession(['panel_ok' => true])->get(route('orders.receipt', $order))->assertOk();
    }

    public function test_horario_pasado_se_rechaza_el_mismo_dia(): void
    {
        Carbon::setTestNow(Carbon::parse('next wednesday 12:20'));
        $cart = [['pid' => $this->id('Ensalada Ibérica'), 'qty' => 1]];
        $hoy = now()->toDateString();

        $this->post('/pedido', $this->payload($cart, ['delivery_date' => $hoy, 'scheduled_time' => '11:30']))
            ->assertSessionHasErrors('scheduled_time');   // ya pasó
        $this->post('/pedido', $this->payload($cart, ['delivery_date' => $hoy, 'scheduled_time' => '12:30']))
            ->assertSessionHasErrors('scheduled_time');   // faltan 10 minutos: no llega
        $this->post('/pedido', $this->payload($cart, ['delivery_date' => $hoy, 'scheduled_time' => '13:00']))
            ->assertSessionHasNoErrors();

        Carbon::setTestNow();
    }

    public function test_a_las_12_30_no_se_puede_pedir_para_las_12_30_sino_desde_las_13(): void
    {
        $this->assertSame(20, config('salade.lead_minutes'));   // lo que tarda la cocina
        $cart = [['pid' => $this->id('Ensalada Ibérica'), 'qty' => 1]];
        $mie = Carbon::parse('next wednesday')->toDateString();
        $pedir = function (string $ahora, string $para, ?string $dia = null) use ($cart, $mie) {
            Carbon::setTestNow(Carbon::parse($mie.' '.$ahora));
            $this->flushSession();

            return $this->post('/pedido', $this->payload($cart, ['delivery_date' => $dia ?? $mie, 'scheduled_time' => $para]));
        };

        $pedir('12:30:40', '12:30')->assertSessionHasErrors('scheduled_time');
        $pedir('12:30:40', '13:00')->assertSessionHasNoErrors();
        $pedir('12:10:50', '12:30')->assertSessionHasNoErrors();      // justo a tiempo
        $pedir('12:15:00', '12:30')->assertSessionHasErrors('scheduled_time');
        $pedir('14:25:00', '14:30')->assertSessionHasErrors('scheduled_time');
        $pedir('14:25:00', '19:00')->assertSessionHasNoErrors();      // queda el turno noche
        $pedir('12:30:40', '12:30', Carbon::parse($mie)->addDay()->toDateString())->assertSessionHasNoErrors();   // otro dia: libre

        Carbon::setTestNow();
    }

    public function test_anticipacion_minima_se_cambia_desde_configuraciones(): void
    {
        $cart = [['pid' => $this->id('Ensalada Ibérica'), 'qty' => 1]];
        $mie = Carbon::parse('next wednesday')->toDateString();
        $guardar = fn (string $v) => $this->withSession(['panel_ok' => true])->post(route('settings.save'), ['lead_minutes' => $v]);
        $pedir = fn () => $this->post('/pedido', $this->payload($cart, ['delivery_date' => $mie, 'scheduled_time' => '13:00']));
        Carbon::setTestNow(Carbon::parse($mie.' 12:30:00'));

        // sin tocar nada son 20 minutos, y se ven en Configuraciones
        $this->assertSame(20, \App\Models\Setting::leadMinutes());
        $this->withSession(['panel_ok' => true])->get(route('settings'))->assertOk()->assertSee('Anticipación mínima')->assertSee('name="lead_minutes" value="20"', false);
        $this->get('/')->assertSee('const LEAD = 20;', false);
        $pedir()->assertSessionHasNoErrors();

        // con 45 minutos, a las 12:30 ya no se puede pedir para las 13:00
        $guardar('45')->assertSessionHasNoErrors();
        $this->get('/')->assertSee('const LEAD = 45;', false);
        $pedir()->assertSessionHasErrors('scheduled_time');

        // valores invalidos no se guardan
        $guardar('-5')->assertSessionHasErrors('lead_minutes');
        $guardar('abc')->assertSessionHasErrors('lead_minutes');
        $guardar('500')->assertSessionHasErrors('lead_minutes');
        $this->assertSame(45, \App\Models\Setting::leadMinutes());

        // 0 = sin anticipacion; vacio = vuelve a 20
        $guardar('0')->assertSessionHasNoErrors();
        $this->assertSame(0, \App\Models\Setting::leadMinutes());
        $guardar('')->assertSessionHasNoErrors();
        $this->assertSame(20, \App\Models\Setting::leadMinutes());

        Carbon::setTestNow();
    }

    public function test_tartas_deshabilitadas_fuera_de_martes_y_jueves_en_carta_y_panel(): void
    {
        $this->seed(\Database\Seeders\ProductSeeder::class);
        $tarta = \App\Models\Product::where('category', 'tarta')->first();

        // Carta: el servidor informa su fecha (la carta deshabilita las tartas segun el dia elegido)
        \Illuminate\Support\Carbon::setTestNow('2026-12-16 10:00:00');   // miercoles
        $this->get('/')->assertOk()->assertSee('const SERVER = { date: \'2026-12-16\'', false);

        // Panel: miercoles no se pueden agregar tartas; jueves si
        $mk = fn (string $d) => \App\Models\Order::create(['customer_name' => 'Ana', 'delivery_date' => $d, 'source' => 'manual']);
        $panel = $this->withSession(['panel_ok' => true]);
        $mie = $mk('2026-12-16');
        $panel->post(route('orders.product', $mie), ['product_id' => $tarta->id, 'qty' => 1])->assertSessionHas('warn');
        $this->assertSame(0, $mie->items()->count());
        $panel->post(route('orders.items', $mie), ['items' => '1 tarta de choclo'])->assertSessionHas('warn');
        $this->assertSame(0, $mie->items()->count());

        $jue = $mk('2026-12-17');
        $panel->post(route('orders.product', $jue), ['product_id' => $tarta->id, 'qty' => 1])->assertSessionMissing('warn');
        $this->assertSame(1, $jue->items()->count());
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_barrio_se_guarda_en_envio_y_se_muestra_en_gracias_y_whatsapp(): void
    {
        $o = \App\Models\Order::create(['customer_name' => 'Ana', 'delivery_type' => 'envio', 'address' => 'Calle 1', 'neighborhood' => 'Centro',
            'scheduled_time' => '13:00', 'delivery_date' => now()->toDateString(), 'source' => 'web']);
        $this->assertSame('Calle 1 · Barrio Centro', $o->fullAddress());
        $url = \Illuminate\Support\Facades\URL::signedRoute('gracias', ['order' => $o->id]);
        $this->get($url)->assertOk()->assertSee('Calle 1 · Barrio Centro');

        $this->withSession(['panel_ok' => true])->getJson(route('panel.search', ['q' => 'centro']))->assertJsonPath('results.0.id', $o->id);
    }

    public function test_referencia_de_la_casa_se_guarda_y_sale_en_gracias_ticket_y_panel(): void
    {
        $zona = \App\Models\DeliveryZone::orderBy('sort')->firstOrFail();
        $cart = [['pid' => $this->id('Ensalada Queen'), 'qty' => 1]];
        $envio = ['delivery_type' => 'envio', 'address' => 'Rivadavia 335', 'neighborhood' => 'Centro', 'delivery_zone_id' => $zona->id];
        $this->get('/')->assertOk()->assertSee('Referencia para encontrar la casa (opcional)');

        $r = $this->post('/pedido', $this->payload($cart, $envio + ['address_ref' => ' Portón negro, primer piso ']))->assertSessionHasNoErrors();
        $o = Order::latest('id')->firstOrFail();
        $this->assertSame('Portón negro, primer piso', $o->address_ref);
        $this->assertSame('Centro', $o->neighborhood);      // el barrio queda limpio
        $this->get($r->headers->get('Location'))->assertOk()->assertSee('referencia: Portón negro, primer piso');

        $panel = $this->withSession(['panel_ok' => true]);
        $panel->get(route('kitchen.tickets.show', $o))->assertOk()
            ->assertSeeInOrder(['ENVÍO A: Rivadavia 335 · Barrio Centro', 'Ref: Portón negro, primer piso', 'Tel:']);
        $panel->get(route('panel', ['fecha' => $o->delivery_date->toDateString()]))->assertOk()->assertSee('Referencia:')->assertSee('Portón negro, primer piso');

        // se corrige desde el panel
        $panel->put(route('orders.update', $o), ['delivery_type' => 'envio', 'address' => 'Rivadavia 335', 'address_ref' => 'Rejas blancas']);
        $this->assertSame('Rejas blancas', $o->fresh()->address_ref);

        // es opcional, y en los retiros no se guarda
        $this->post('/pedido', $this->payload($cart, $envio))->assertSessionHasNoErrors();
        $sin = Order::latest('id')->firstOrFail();
        $this->assertNull($sin->address_ref);
        $panel->get(route('kitchen.tickets.show', $sin))->assertDontSee('Ref:');
        $this->post('/pedido', $this->payload($cart, ['address_ref' => 'algo']))->assertSessionHasNoErrors();
        $this->assertNull(Order::latest('id')->firstOrFail()->address_ref);
    }

    public function test_mapa_de_envio_calcula_la_zona_por_distancia_en_el_servidor(): void
    {
        $zonas = \App\Models\DeliveryZone::orderBy('sort')->get();
        $cerca = $zonas[0];    // Casco: hasta 500 m
        $media = $zonas[1];    // hasta 1200 m
        $cerca->update(['radius_m' => 500]);
        $media->update(['radius_m' => 1200]);
        $cart = [['pid' => $this->id('Ensalada Queen'), 'qty' => 1]];
        $c = config('salade.map_center');

        // apagado (por defecto): la carta usa el selector de zonas y no muestra el mapa
        $this->get('/')->assertDontSee('id="mapEl"', false)->assertSee('delivery_zone_id');

        // encendido: aparece el mapa y desaparece el selector
        \App\Models\Setting::put('map_enabled', '1');
        $this->get('/')->assertOk()->assertSee('id="mapEl"', false)->assertSee('id="locateBtn"', false)->assertDontSee('id="delivery_zone_id"', false);

        $envio = fn (float $dLat, array $over = []) => $this->payload($cart, [
            'delivery_type' => 'envio', 'address' => 'Calle 1', 'lat' => $c['lat'] + $dLat, 'lng' => $c['lng'],
        ] + $over);

        // sin marcar el mapa: pasa igual con la direccion escrita, envio a coordinar por WhatsApp
        $this->post('/pedido', $this->payload($cart, ['delivery_type' => 'envio', 'address' => 'Calle 1']))->assertSessionHasNoErrors()->assertRedirect();
        $sinPin = Order::latest('id')->firstOrFail();
        $this->assertTrue($sinPin->fee_pending);
        $this->assertSame(0, $sinPin->delivery_fee);
        $this->assertNull($sinPin->lat);
        $this->assertSame('Calle 1', $sinPin->address);

        // fuera de la ultima zona (~2,2 km): tambien pasa, con la ubicacion guardada y el envio a coordinar
        $this->post('/pedido', $envio(0.02))->assertSessionHasNoErrors()->assertRedirect();
        $fuera = Order::latest('id')->firstOrFail();
        $this->assertTrue($fuera->fee_pending);
        $this->assertSame(0, $fuera->delivery_fee);
        $this->assertNull($fuera->delivery_zone_id);
        $this->assertNotNull($fuera->lat);
        $this->assertSame(2, Order::count());

        // ~220 m: zona cercana, con su precio; el delivery_zone_id y el fee del navegador se ignoran
        $this->post('/pedido', $envio(0.002, ['delivery_zone_id' => $media->id, 'delivery_fee' => 1]))->assertRedirect();
        $o1 = Order::latest('id')->firstOrFail();
        $this->assertSame($cerca->id, $o1->delivery_zone_id);
        $this->assertSame($cerca->price, $o1->delivery_fee);
        $this->assertFalse($o1->fee_pending);
        $this->assertNotNull($o1->lat);
        $this->assertStringContainsString('google.com/maps?q=', $o1->mapUrl());

        // ~890 m: la zona del medio
        $this->post('/pedido', $envio(0.008))->assertRedirect();
        $o2 = Order::latest('id')->firstOrFail();
        $this->assertSame($media->id, $o2->delivery_zone_id);
        $this->assertSame($media->price, $o2->delivery_fee);

        // el panel muestra el link al mapa para el cadete
        $this->assertStringContainsString('https://www.google.com/maps?q=', $o2->mapUrl());

        // retiro: no pide mapa ni guarda coordenadas
        $this->post('/pedido', $this->payload($cart, ['lat' => $c['lat'], 'lng' => $c['lng']]))->assertRedirect();
        $o3 = Order::latest('id')->firstOrFail();
        $this->assertNull($o3->lat);
        $this->assertSame(0, $o3->delivery_fee);
    }

    public function test_envio_fuera_de_zona_avisa_en_gracias_y_se_resuelve_en_el_panel(): void
    {
        $zona = \App\Models\DeliveryZone::orderBy('sort')->firstOrFail();
        $zona->update(['radius_m' => 500]);
        \App\Models\Setting::put('map_enabled', '1');
        $c = config('salade.map_center');
        $cart = [['pid' => $this->id('Ensalada Queen'), 'qty' => 1]];

        $r = $this->post('/pedido', $this->payload($cart, [
            'delivery_type' => 'envio', 'address' => 'Ruta 38 km 5', 'lat' => $c['lat'] + 0.05, 'lng' => $c['lng'],
        ]));
        $r->assertRedirect();
        $o = Order::latest('id')->firstOrFail();
        $this->assertTrue($o->fee_pending);

        // Gracias: avisa que el envio se coordina y ofrece WhatsApp, aunque todavia no haya forma de pago
        $this->get($r->headers->get('Location'))->assertOk()
            ->assertSee('Coordinamos el costo del envío')
            ->assertSee('Consultar costo del envío por WhatsApp')
            ->assertSee('Total (sin envío)')
            ->assertSee('wa.me/5493834123456', false);

        // panel: la tarjeta lo marca como pendiente de acordar
        $panel = $this->withSession(['panel_ok' => true]);
        $dia = ['fecha' => $o->delivery_date->toDateString()];
        $panel->get(route('panel', $dia))->assertOk()->assertSee('Envío a coordinar')->assertSee('Falta acordar el costo del envío');

        // al cargar el costo desde el panel se suma al total y deja de estar pendiente
        $panel->put(route('orders.update', $o), ['customer_name' => $o->customer_name, 'delivery_type' => 'envio', 'address' => $o->address, 'delivery_fee' => 3500])->assertRedirect();
        $o->refresh();
        $this->assertFalse($o->fee_pending);
        $this->assertSame(3500, $o->delivery_fee);
        $this->assertSame($o->itemsTotal() + 3500, $o->total());
        $panel->get(route('panel', $dia))->assertOk()->assertDontSee('Falta acordar el costo del envío');
    }

    public function test_mapa_sin_zonas_con_radio_queda_apagado(): void
    {
        \App\Models\Setting::put('map_enabled', '1');   // prendido pero ninguna zona tiene radio
        $this->assertFalse(\App\Models\Setting::deliveryMap()['enabled']);
        $this->get('/')->assertDontSee('id="mapEl"', false);
    }
}
