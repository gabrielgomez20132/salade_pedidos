<?php

namespace Tests\Feature;

use App\Models\CashClosing;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Prueba de carga: que el sistema aguante un dia con muchisimos pedidos (100 y mas)
 * sin romperse, sin perder pedidos, sin sumar mal y sin ponerse lento.
 *
 * Nota: PHPUnit ejecuta de a un pedido por vez. Para mandar pedidos realmente en
 * paralelo contra un servidor de prueba esta el script tests/load/pedidos_paralelos.sh
 */
class CargaTest extends TestCase
{
    use RefreshDatabase;

    /** Cantidad de pedidos. Por defecto 100; para otra cantidad: set CARGA_N=300 (Windows) o CARGA_N=300 php artisan test ... */
    private int $n = 100;

    protected function setUp(): void
    {
        parent::setUp();
        $this->n = max(20, (int) (getenv('CARGA_N') ?: 100));
        $this->seed(ProductSeeder::class);
        config(['salade.whatsapp' => '5493834123456']);
    }

    /** Crea $n pedidos de hoy y devuelve el total esperado (calculado aparte, sin usar Order::total()). */
    private function makeOrders(int $n, string $status = 'nuevo', int $from = 1, array $over = []): int
    {
        $products = Product::where('active', true)->where('price', '>', 0)->where('category', '!=', 'plan')->orderBy('id')->get();
        $expected = 0;

        for ($i = $from; $i < $from + $n; $i++) {
            $envio = $i % 3 === 0;
            $fee = $envio ? 1800 + 100 * ($i % 5) : 0;
            $o = Order::create($over + [
                'customer_name' => sprintf('Cliente %03d', $i),
                'phone' => '38341'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'delivery_type' => $envio ? 'envio' : 'retiro',
                'address' => $envio ? 'Calle '.$i : null,
                'neighborhood' => $envio ? 'Barrio '.($i % 7) : null,
                'delivery_fee' => $fee,
                'scheduled_time' => sprintf('%02d:%02d', 11 + intdiv($i % 8, 2), ($i % 2) * 30),
                'delivery_date' => today()->toDateString(),
                'status' => $status,
                'delivered_at' => $status === 'entregado' ? now() : null,
                'paid' => $i % 2 === 0,
                'source' => $i % 4 === 0 ? 'manual' : 'web',
            ]);
            $sum = 0;
            foreach ([0, 1, 2] as $k) {
                $p = $products[($i + $k * 5) % $products->count()];
                $q = 1 + (($i + $k) % 3);
                $o->items()->create(['product_id' => $p->id, 'name' => $p->name, 'unit_price' => $p->price, 'quantity' => $q]);
                $sum += $q * $p->price;
            }
            $expected += $sum + $fee;
        }

        return $expected;
    }

    private function logged()
    {
        return $this->withSession(['panel_ok' => true]);
    }

    /** Cantidad de consultas SQL que hace una pagina del panel. */
    private function queries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->logged()->get($url)->assertOk();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $n;
    }

    public function test_100_pedidos_desde_la_carta_se_guardan_todos_con_su_total(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);   // el limite de 10 por minuto es por IP; aca simulamos muchos clientes
        $products = Product::where('active', true)->where('price', '>', 0)
            ->whereNotIn('category', ['plan', 'tarta'])->orderBy('id')->get();
        $zona = DeliveryZone::orderBy('sort')->firstOrFail();
        $dia = Carbon::now()->next(Carbon::WEDNESDAY)->toDateString();
        $esperado = 0;

        for ($i = 1; $i <= $this->n; $i++) {
            $cart = [];
            $suma = 0;
            foreach ([0, 1] as $k) {
                $p = $products[($i + $k * 3) % $products->count()];
                $q = 1 + (($i + $k) % 3);
                $cart[] = ['pid' => $p->id, 'qty' => $q];
                $suma += $p->price * $q;
            }
            $envio = $i % 2 === 0;
            $this->post('/pedido', [
                'customer_name' => "Cliente $i",
                'phone' => '3834123456',
                'delivery_type' => $envio ? 'envio' : 'retiro',
                'address' => $envio ? "Calle $i" : null,
                'delivery_zone_id' => $envio ? $zona->id : null,
                'delivery_date' => $dia,
                'scheduled_time' => '13:00',
                'cart' => json_encode($cart),
            ])->assertRedirect()->assertSessionHasNoErrors();
            $esperado += $suma + ($envio ? $zona->price : 0);
        }

        $this->assertSame($this->n, Order::count(), 'Se perdieron pedidos');
        $this->assertSame($this->n, Order::distinct('id')->count('id'));
        $orders = Order::with('items')->get();
        $this->assertSame($esperado, (int) $orders->sum(fn ($o) => $o->total()), 'Los totales no coinciden');
        $this->assertTrue($orders->every(fn ($o) => $o->items->count() === 2 && $o->total() > 0), 'Hay pedidos sin items o sin total');
        $this->assertSame(intdiv($this->n, 2), $orders->where('delivery_type', 'envio')->count());
    }

    public function test_el_panel_no_hace_mas_consultas_por_cada_pedido_nuevo(): void
    {
        // Si alguna pantalla hiciera una consulta por pedido, con 100 pedidos se volveria lenta.
        $rutas = [
            'panel' => route('panel'),
            'tablero' => route('panel.board'),
            'estado' => route('panel.estado'),
            'ventas' => route('sales'),
            'cierre' => route('closing'),
            'cocina' => route('kitchen'),
            'tablero cocina' => route('kitchen.board'),
            'tickets pendientes' => route('kitchen.tickets.pending'),
        ];

        $this->makeOrders(10, 'nuevo');
        $this->makeOrders(5, 'preparando', 11);
        $this->makeOrders(5, 'entregado', 16);
        foreach ($rutas as $url) {
            $this->queries($url);   // calentamiento
        }
        $pocos = array_map(fn ($u) => $this->queries($u), $rutas);

        $a = intdiv($this->n * 40, 100);
        $b = intdiv($this->n * 30, 100);
        $c = $this->n - $a - $b;
        $this->makeOrders($a, 'nuevo', 21);
        $this->makeOrders($b, 'preparando', 21 + $a);
        $this->makeOrders($c, 'entregado', 21 + $a + $b);   // ahora son n + 20 pedidos
        $total = $this->n + 20;
        $muchos = [];
        foreach ($rutas as $nombre => $url) {
            $t = microtime(true);
            $muchos[$nombre] = $this->queries($url);
            $seg = microtime(true) - $t;
            $this->assertLessThan(5.0, $seg, "«{$nombre}» tardó demasiado con {$total} pedidos (".round($seg, 2).' s)');
        }

        foreach (array_keys($rutas) as $i => $nombre) {
            $this->assertLessThanOrEqual(
                array_values($pocos)[$i] + 3,
                $muchos[$nombre],
                "«{$nombre}» hace más consultas cuanto más pedidos hay (".array_values($pocos)[$i].' con 20 pedidos, '.$muchos[$nombre]." con {$total})"
            );
        }

        // y el panel muestra a los clientes de principio y de fin de la lista
        $this->logged()->get(route('panel'))->assertOk()->assertSee('Cliente 001')->assertSee('Cliente 021');
    }

    public function test_cierre_de_caja_con_100_pedidos_suma_bien_y_se_puede_repetir(): void
    {
        $esperado = $this->makeOrders($this->n, 'entregado');
        $this->makeOrders(10, 'nuevo', 200);   // estos siguen abiertos: no entran en la caja

        $this->logged()->post(route('closing.store'), ['fecha' => today()->toDateString()])->assertRedirect()->assertSessionHasNoErrors();

        $c = CashClosing::firstOrFail();
        $this->assertSame($this->n, $c->orders_count);
        $this->assertSame($esperado, (int) $c->total, 'El cierre no suma lo mismo que los pedidos');
        $this->assertSame(10, $c->open_count);
        $this->assertSame(1, $c->times_closed);
        $this->assertGreaterThan(0, $c->items()->count());
        $this->assertSame($this->n, count($c->detail));

        // cerrar de nuevo reemplaza el cierre (no duplica)
        $this->logged()->post(route('closing.store'), ['fecha' => today()->toDateString()])->assertRedirect();
        $this->assertSame(1, CashClosing::count());
        $this->assertSame(2, CashClosing::firstOrFail()->times_closed);

        $this->logged()->get(route('closings'))->assertOk();
        $this->logged()->get(route('closing'))->assertOk();
    }

    public function test_100_tickets_de_cocina_se_imprimen_una_sola_vez_cada_uno(): void
    {
        $this->makeOrders($this->n, 'nuevo');
        $this->assertSame(0, Order::where('status', 'preparando')->count());

        // el personal los pasa a cocina uno por uno
        foreach (Order::orderBy('id')->get() as $o) {
            $this->logged()->post(route('orders.status', $o), ['status' => 'preparando'])->assertRedirect();
        }
        $this->assertSame($this->n, Order::where('status', 'preparando')->whereNull('kitchen_printed_at')->count());

        $pend = $this->logged()->get(route('kitchen.tickets.pending'))->assertOk()->json('ids');
        $this->assertCount($this->n, $pend);

        // dos pantallas abiertas intentan imprimir cada ticket: solo una lo consigue
        $impresos = 0;
        foreach ($pend as $id) {
            $a = $this->logged()->post(route('kitchen.tickets.claim', ['order' => $id]))->json('ok');
            $b = $this->logged()->post(route('kitchen.tickets.claim', ['order' => $id]))->json('ok');
            $this->assertTrue($a);
            $this->assertFalse($b, "El ticket #$id se imprimiria dos veces");
            $impresos++;
        }
        $this->assertSame($this->n, $impresos);
        $this->assertCount(0, $this->logged()->get(route('kitchen.tickets.pending'))->json('ids'));

        // si un pedido vuelve a cocina, su ticket se vuelve a imprimir
        $o = Order::firstOrFail();
        $this->logged()->post(route('orders.status', $o), ['status' => 'listo']);
        $this->logged()->post(route('orders.status', $o), ['status' => 'preparando']);
        $this->assertCount(1, $this->logged()->get(route('kitchen.tickets.pending'))->json('ids'));

        // y el ticket de cualquier pedido se puede abrir
        $this->logged()->get(route('kitchen.tickets.show', $o))->assertOk()->assertSee('COCINA');
    }

    public function test_pasar_100_pedidos_por_todo_el_flujo_no_pierde_ninguno(): void
    {
        $this->makeOrders($this->n, 'nuevo');
        foreach (['preparando', 'listo', 'entregado'] as $estado) {
            foreach (Order::orderBy('id')->get() as $o) {
                $this->logged()->post(route('orders.status', $o), ['status' => $estado])->assertRedirect();
            }
            $this->assertSame($this->n, Order::where('status', $estado)->count(), "Se perdieron pedidos al pasar a «{$estado}»");
        }
        $this->assertSame($this->n, Order::whereNotNull('delivered_at')->count());
        $this->logged()->get(route('panel'))->assertOk();
        $this->logged()->get(route('sales'))->assertOk();
    }
}
