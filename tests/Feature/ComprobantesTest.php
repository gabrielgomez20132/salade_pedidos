<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pantalla /comprobantes: pedidos de la carta sin comprobante, para escribirles por WhatsApp. */
class ComprobantesTest extends TestCase
{
    use RefreshDatabase;

    private function pedido(string $nombre, array $over = []): Order
    {
        $o = Order::create($over + [
            'customer_name' => $nombre, 'phone' => '3834123456', 'delivery_type' => 'retiro', 'scheduled_time' => '13:00',
            'delivery_date' => today()->toDateString(), 'status' => 'nuevo', 'source' => 'web',
        ]);
        $o->items()->create(['name' => 'Ensalada Queen', 'quantity' => 2, 'unit_price' => 7500]);

        return $o;
    }

    private function pantalla()
    {
        return $this->withSession(['panel_ok' => true])->get('/comprobantes')->assertOk();
    }

    public function test_pide_la_clave_del_panel(): void
    {
        $this->get('/comprobantes')->assertRedirect(route('login'));
    }

    public function test_solo_aparecen_los_que_deben_el_comprobante(): void
    {
        $this->pedido('Debe Hoy');
        $this->pedido('Debe Ayer', ['delivery_date' => today()->subDay()->toDateString(), 'status' => 'entregado']);
        $this->pedido('Debe Manana', ['delivery_date' => today()->addDay()->toDateString()]);
        $this->pedido('Subio Comprobante', ['receipt_path' => 'comprobantes/x.jpg']);
        $this->pedido('Ya Pago', ['paid' => true]);
        $this->pedido('Paga Local', ['pay_at_shop' => true]);
        $this->pedido('Cancelado', ['status' => 'cancelado']);
        $this->pedido('Cargado A Mano', ['source' => 'manual']);

        $this->pantalla()
            ->assertSeeInOrder(['Para hoy', 'Debe Hoy', 'Próximos días', 'Debe Manana', 'De días anteriores', 'Debe Ayer'])
            ->assertSee('Hay 3 pedidos')->assertSee('45.000')
            ->assertDontSee('Subio Comprobante')->assertDontSee('Ya Pago')->assertDontSee('Paga Local')
            ->assertDontSee('Cargado A Mano')->assertDontSee('· Cancelado');

        // el boton del panel esta junto a Configuraciones y lleva el contador
        $this->get(route('panel'))->assertOk()->assertSee(route('receipts.pending'))->assertSee('Comprobantes <b class="cnt">3</b>', false);
    }

    public function test_el_boton_abre_el_chat_del_cliente_con_monto_y_enlace_para_subirlo(): void
    {
        $o = $this->pedido('Majo');
        $html = $this->pantalla()->assertSee('Pedir comprobante')->getContent();

        $this->assertSame(1, preg_match('~href="(https://wa\.me/5493834123456\?text=[^"]+)"~', $html, $m));
        $texto = rawurldecode(explode('?text=', html_entity_decode($m[1]))[1]);
        $this->assertStringContainsString('Hola Majo', $texto);
        $this->assertStringContainsString('pedido #'.$o->id.' para hoy a las 13:00 hs', $texto);
        $this->assertStringContainsString('$ 15.000', $texto);

        // el enlace del mensaje le abre al cliente su pagina para subir el comprobante
        $this->assertSame(1, preg_match('~https?://\S+/gracias/\S+~', $texto, $u));
        $this->flushSession();
        $this->get($u[0])->assertOk()->assertSee('Majo');
    }

    public function test_detalla_si_es_envio_con_direccion_o_si_retira(): void
    {
        $this->pedido('Con Envio', ['delivery_type' => 'envio', 'address' => 'Rivadavia 335', 'neighborhood' => 'Centro', 'delivery_fee' => 1800]);
        $this->pantalla()->assertSee('Envío a:')->assertSee('Rivadavia 335 · Barrio Centro')
            ->assertSee('16.800')->assertSee('incluye envío $ 1.800')->assertDontSee('Retira en el local');

        Order::query()->delete();
        $this->pedido('Fuera De Zona', ['delivery_type' => 'envio', 'address' => 'Ruta 38 km 5', 'fee_pending' => true]);
        $this->pantalla()->assertSee('Ruta 38 km 5')->assertSee('Envío a coordinar')->assertDontSee('incluye envío');

        Order::query()->delete();
        $this->pedido('Retira');
        $this->pantalla()->assertSee('Retira en el local')->assertDontSee('Envío a:')->assertDontSee('incluye envío');
    }

    public function test_al_marcar_pagado_sale_de_la_lista(): void
    {
        $o = $this->pedido('Majo');
        $this->pantalla()->assertSee('Majo');
        $this->from('/comprobantes')->post(route('orders.paid', $o))->assertRedirect('/comprobantes');
        $this->pantalla()->assertDontSee('Majo')->assertSee('No hay comprobantes pendientes');
    }

    public function test_telefonos_escritos_de_distintas_formas(): void
    {
        $n = fn (?string $p) => (new Order(['phone' => $p]))->whatsappNumber();

        $this->assertSame('5493834123456', $n('383 412-3456'));
        $this->assertSame('5493834123456', $n('0383 15 4123456'));
        $this->assertSame('5493834123456', $n('+54 9 383 4123456'));
        $this->assertSame('5493834123456', $n('54 383 4123456'));
        $this->assertSame('5493815123456', $n('3815123456'));   // Tucuman: el 15 es parte del numero
        $this->assertNull($n('4123456'));                        // sin codigo de area
        $this->assertNull($n(null));

        // sin un telefono util no se ofrece el chat, pero el pedido igual aparece
        $this->pedido('Sin Area', ['phone' => '4123456']);
        $this->pantalla()->assertSee('Sin Area')->assertSee('Teléfono incompleto')->assertDontSee('Pedir comprobante');
    }
}
