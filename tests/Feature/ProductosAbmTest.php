<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SaboresJugoSeeder;
use Database\Seeders\SandwichSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Carta manejada desde el panel: alta, edicion, baja y orden de productos. */
class ProductosAbmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        config(['salade.whatsapp' => '5493834123456']);
    }

    private function logged(): static
    {
        return $this->withSession(['panel_ok' => true]);
    }

    private function nuevo(array $over = []): array
    {
        return $over + [
            'category' => 'ensalada',
            'name' => 'Ensalada Mediterránea',
            'price' => 7900,
            'description' => '',
            'ingredients' => "Atún\nAceituna negra\nTomate cherry",
            'choices' => "Base: Arroz, Fideo\nHojas: Lechuga, Rúcula",
            'active' => '1',
        ];
    }

    public function test_sin_clave_no_se_puede_tocar_la_carta(): void
    {
        $p = Product::first();
        $this->get(route('products.create'))->assertRedirect('/login');
        $this->post(route('products.store'), $this->nuevo())->assertRedirect('/login');
        $this->put(route('products.update', $p), $this->nuevo())->assertRedirect('/login');
        $this->delete(route('products.destroy', $p))->assertRedirect('/login');
        $this->post(route('products.move', $p), ['dir' => 'up'])->assertRedirect('/login');
        $this->assertNotNull(Product::find($p->id));
    }

    public function test_pantallas_de_la_carta_se_abren(): void
    {
        $p = Product::where('name', 'Ensalada Ibérica')->firstOrFail();
        $this->logged()->get(route('products'))->assertOk()->assertSee('Nuevo producto')->assertSee('Ensalada Ibérica');
        $this->logged()->get(route('products.create'))->assertOk()->assertSee('Crear producto');
        $this->logged()->get(route('products.edit', $p))->assertOk()
            ->assertSee('Jamón crudo')            // sus ingredientes actuales se ven para editarlos
            ->assertSee('Base: Arroz, Fideo')     // y sus opciones
            ->assertSee('Eliminar producto');
    }

    public function test_crear_un_producto_con_ingredientes_y_opciones_aparece_en_la_carta(): void
    {
        $antes = Product::count();
        $this->logged()->post(route('products.store'), $this->nuevo())->assertRedirect(route('products'))->assertSessionHasNoErrors();
        $this->assertSame($antes + 1, Product::count());

        $p = Product::where('name', 'Ensalada Mediterránea')->firstOrFail();
        $this->assertSame(7900, $p->price);
        $this->assertTrue($p->active);
        $this->assertSame(['Atún', 'Aceituna negra', 'Tomate cherry'], $p->ingredients);
        $this->assertSame([['label' => 'Base', 'options' => ['Arroz', 'Fideo']], ['label' => 'Hojas', 'options' => ['Lechuga', 'Rúcula']]], $p->choices);
        $this->assertSame('ensalada mediterranea', $p->aliases);   // por defecto, su nombre sin tildes
        $this->assertSame((int) Product::max('sort'), (int) $p->sort);   // queda al final

        $this->get('/')->assertOk()->assertSee('Ensalada Mediterránea')->assertSee('Aceituna negra');
    }

    public function test_un_producto_nuevo_se_puede_pedir_desde_la_carta(): void
    {
        $this->logged()->post(route('products.store'), $this->nuevo(['category' => 'bebida', 'name' => 'Limonada', 'price' => 2500, 'ingredients' => '', 'choices' => '']))->assertSessionHasNoErrors();
        $p = Product::where('name', 'Limonada')->firstOrFail();
        $dia = \Illuminate\Support\Carbon::now()->next(\Illuminate\Support\Carbon::WEDNESDAY)->toDateString();

        $this->post('/pedido', [
            'customer_name' => 'Ana', 'phone' => '3834000000', 'delivery_type' => 'retiro',
            'delivery_date' => $dia, 'scheduled_time' => '13:00',
            'cart' => json_encode([['pid' => $p->id, 'qty' => 2]]),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $o = Order::latest('id')->firstOrFail()->load('items');
        $this->assertSame(5000, $o->total());
        $this->assertSame('Limonada', $o->items->first()->name);
    }

    public function test_validaciones_nombre_repetido_categoria_y_opciones_mal_escritas(): void
    {
        $this->logged()->post(route('products.store'), $this->nuevo(['name' => 'Ensalada Ibérica']))->assertSessionHasErrors('name');
        $this->logged()->post(route('products.store'), $this->nuevo(['category' => 'inventada']))->assertSessionHasErrors('category');
        $this->logged()->post(route('products.store'), $this->nuevo(['name' => '']))->assertSessionHasErrors('name');
        $this->logged()->post(route('products.store'), $this->nuevo(['name' => 'X1', 'choices' => 'Arroz o fideo']))->assertSessionHasErrors('choices');
        $this->logged()->post(route('products.store'), $this->nuevo(['name' => 'X2', 'choices' => "Base: Arroz\nBase: Fideo"]))->assertSessionHasErrors('choices');
        $this->logged()->post(route('products.store'), $this->nuevo(['name' => 'X3', 'price' => 'caro']))->assertSessionHasErrors('price');
        $this->assertSame(0, Product::whereIn('name', ['X1', 'X2', 'X3'])->count());
    }

    public function test_editar_conserva_lo_que_no_se_toca_y_deja_cambiar_el_resto(): void
    {
        $p = Product::where('name', 'Ensalada Especial')->firstOrFail();
        $ing = $p->ingredients;

        $this->logged()->put(route('products.update', $p), [
            'category' => $p->category, 'name' => $p->name, 'price' => 8100, 'description' => '',
            'ingredients' => implode("\n", $ing), 'choices' => 'Base: Arroz, Fideo', 'aliases' => $p->aliases, 'active' => '1',
        ])->assertRedirect(route('products'))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame(8100, $p->price);
        $this->assertSame($ing, $p->ingredients);                 // los ingredientes no cambian
        $this->assertSame('especial', $p->aliases);               // ni sus palabras de reconocimiento

        // quitar un ingrediente, renombrar y dejar de mostrarlo en la carta
        $this->logged()->put(route('products.update', $p), [
            'category' => $p->category, 'name' => 'Ensalada Especial XL', 'price' => 8100, 'description' => '',
            'ingredients' => "Pollo\nQueso", 'choices' => '', 'aliases' => 'especial',
        ])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame('Ensalada Especial XL', $p->name);
        $this->assertSame(['Pollo', 'Queso'], $p->ingredients);
        $this->assertSame([], $p->choices);
        $this->assertFalse($p->active);                           // sin tildar "Activo" queda oculto
        $this->get('/')->assertDontSee('Ensalada Especial XL');
    }

    public function test_renombrar_mueve_la_foto_subida_con_el_producto(): void
    {
        $p = Product::where('name', 'Ensalada Especial')->firstOrFail();
        $dir = public_path('uploads/carta');
        @mkdir($dir, 0775, true);
        $viejo = $dir.'/'.$p->photoFile();
        file_put_contents($viejo, 'jpg-de-prueba');

        try {
            $this->logged()->put(route('products.update', $p), [
                'category' => $p->category, 'name' => 'Ensalada Test Renombrada', 'price' => $p->price,
                'ingredients' => '', 'choices' => '', 'active' => '1',
            ])->assertSessionHasNoErrors();
            $p->refresh();
            $nuevo = $dir.'/'.$p->photoFile();
            $this->assertFileExists($nuevo);
            $this->assertFileDoesNotExist($viejo);
        } finally {
            @unlink($viejo);
            @unlink($dir.'/'.Product::find($p->id)->photoFile());
        }
    }

    public function test_eliminar_no_borra_los_pedidos_que_lo_tenian(): void
    {
        $p = Product::where('name', 'Ensalada Queen')->firstOrFail();
        $o = Order::create(['customer_name' => 'Luis', 'delivery_type' => 'retiro', 'delivery_date' => today()->toDateString(), 'scheduled_time' => '13:00', 'status' => 'nuevo', 'source' => 'manual']);
        $item = OrderItem::create(['order_id' => $o->id, 'product_id' => $p->id, 'quantity' => 2, 'unit_price' => 7000, 'name' => $p->name]);

        $this->logged()->delete(route('products.destroy', $p))->assertRedirect(route('products'));

        $this->assertNull(Product::find($p->id));
        $item->refresh();
        $this->assertSame('Ensalada Queen', $item->name);          // el pedido conserva nombre y precio
        $this->assertSame(7000, $item->unit_price);
        $this->assertNull($item->product_id);
        $this->logged()->get(route('panel'))->assertOk();
    }

    public function test_mover_cambia_el_orden_dentro_de_la_categoria(): void
    {
        $lista = fn () => Product::where('category', 'ensalada')->orderBy('sort')->orderBy('id')->pluck('name')->all();
        $antes = $lista();
        $segundo = Product::where('name', $antes[1])->firstOrFail();

        $this->logged()->post(route('products.move', $segundo), ['dir' => 'up'])->assertRedirect();
        $despues = $lista();
        $this->assertSame($antes[1], $despues[0]);
        $this->assertSame($antes[0], $despues[1]);
        $this->assertSame(count($antes), count($despues));

        // bajarlo de nuevo lo deja como estaba; subir el primero de todos no rompe nada
        $this->logged()->post(route('products.move', $segundo->fresh()), ['dir' => 'down'])->assertRedirect();
        $this->assertSame($antes, $lista());
        $primero = Product::where('name', $antes[0])->firstOrFail();
        $this->logged()->post(route('products.move', $primero), ['dir' => 'up'])->assertRedirect();
        $this->assertSame($antes, $lista());

    }

    public function test_el_seeder_no_pisa_precios_ni_cambios_del_panel(): void
    {
        $p = Product::where('name', 'Ensalada Ibérica')->firstOrFail();
        $p->update(['price' => 9999, 'active' => false]);
        $q = Product::create(['category' => 'bebida', 'name' => 'Limonada', 'aliases' => 'limonada', 'price' => 2500, 'sort' => 99]);
        $cantidad = Product::count();

        $this->seed(ProductSeeder::class);   // lo que hace el deploy si no esta registrado

        $this->assertSame($cantidad, Product::count());
        $this->assertSame(9999, $p->fresh()->price);
        $this->assertFalse($p->fresh()->active);
        $this->assertNotNull(Product::find($q->id));
    }

    public function test_el_seeder_carga_la_carta_solo_en_una_base_vacia(): void
    {
        Product::query()->delete();
        $this->seed(ProductSeeder::class);
        $this->assertGreaterThan(20, Product::count());
        $this->assertNotNull(Product::where('name', 'Ensalada Ibérica')->first());
    }

    public function test_packs_de_sandwiches_en_la_carta_y_en_un_pedido(): void
    {
        $this->seed(SandwichSeeder::class);
        $packs = Product::where('category', 'sandwich')->orderBy('sort')->get();
        $this->assertSame(['Pack Mixto', 'Pack Pollo', 'Pack Atún'], $packs->pluck('name')->all());
        $this->assertSame([6500], $packs->pluck('price')->unique()->values()->all());

        $r = $this->get('/')->assertOk();
        $cat = collect($r->viewData('categories'))->firstWhere('key', 'sandwich');
        $this->assertSame('Sandwiches', $cat['label']);
        $this->assertCount(3, $cat['products']);
        $this->assertTrue(collect($cat['products'])->every(fn ($p) => str_contains($p['desc'], 'pan negro')));

        // el cliente saca huevo (de los dos) y palta (solo la lleva el de atun)
        $mixto = $packs[0];
        $this->post(route('menu.store'), [
            'customer_name' => 'Ana', 'phone' => '3834000000', 'delivery_type' => 'retiro',
            'delivery_date' => today()->next('Wednesday')->toDateString(), 'scheduled_time' => '12:00',
            'cart' => json_encode([['pid' => $mixto->id, 'qty' => 2, 'choices' => [], 'removed' => ['Huevo', 'Palta (atún)'], 'note' => '']]),
        ])->assertSessionHasNoErrors();
        $item = OrderItem::latest('id')->firstOrFail();
        $this->assertSame(['Pack Mixto', 2, 6500, 'sin huevo · sin palta (atún)'], [$item->name, (int) $item->quantity, (int) $item->unit_price, $item->notes]);

        // Carta y precios y Ventas la muestran con su nombre
        $item->order->update(['status' => 'entregado', 'delivery_date' => today()]);
        $this->logged()->get(route('products'))->assertOk()->assertSee('Sandwiches')->assertSee('Pack Atún');
        $ventas = $this->logged()->get(route('sales'))->assertOk();
        $ventas->assertSee('Sandwiches');
    }

    public function test_el_seeder_de_sandwiches_no_pisa_cambios_del_panel(): void
    {
        $this->seed(SandwichSeeder::class);
        $p = Product::where('name', 'Pack Pollo')->firstOrFail();
        $p->update(['price' => 9999, 'active' => false]);

        $this->seed(SandwichSeeder::class);

        $this->assertSame(3, Product::where('category', 'sandwich')->count());
        $this->assertSame(9999, $p->fresh()->price);
        $this->assertFalse($p->fresh()->active);
    }

    public function test_los_packs_se_reconocen_en_un_mensaje_pegado(): void
    {
        $this->seed(SandwichSeeder::class);
        $m = new \App\Services\ProductMatcher(Product::all());
        $leer = fn (string $t) => collect($m->scan($t)['hits'])->mapWithKeys(fn ($h) => [$h['product']->name => $h['qty']])->all();

        $this->assertEquals(['Pack Mixto' => 2, 'Pack Atún' => 1], $leer('hola quiero 2 packs mixtos y 1 pack de atún'));
        $this->assertEquals(['Pack Pollo' => 1, 'Wrap Pollo' => 1], $leer('un pack pollo y un wrap de pollo'));
        $this->assertSame([], $leer('2 sandwich de pollo'));   // ambiguo: se carga a mano
    }

    public function test_jugo_natural_con_un_sabor_a_elegir(): void
    {
        $this->seed(SaboresJugoSeeder::class);
        $jugo = Product::where('name', 'Jugo Natural - 500 ml')->firstOrFail();
        $this->assertSame(3500, $jugo->price);
        $this->assertCount(7, $jugo->choices[0]['options']);
        $this->get('/')->assertOk()->assertSee('Jugo Natural - 500 ml');

        $pedir = fn (string $sabor) => $this->post(route('menu.store'), [
            'customer_name' => 'Ana', 'phone' => '3834000000', 'delivery_type' => 'retiro',
            'delivery_date' => today()->next('Wednesday')->toDateString(), 'scheduled_time' => '12:00',
            'cart' => json_encode([['pid' => $jugo->id, 'qty' => 2, 'choices' => ['Sabor' => $sabor], 'removed' => [], 'note' => '']]),
        ]);
        $pedir('Limón con menta y jengibre')->assertSessionHasNoErrors();
        $item = OrderItem::latest('id')->firstOrFail();
        $this->assertSame(['Jugo Natural - 500 ml', 3500, 'Limón con menta y jengibre'], [$item->name, (int) $item->unit_price, $item->notes]);
        $pedir('Kiwi')->assertSessionHasErrors('cart');

        // editarlo desde el panel no rompe los sabores
        $antes = $jugo->choices;
        $this->logged()->put(route('products.update', $jugo), $this->nuevo([
            'category' => 'bebida', 'name' => 'Jugo Natural - 500 ml', 'price' => 4000, 'ingredients' => '',
            'choices' => 'Sabor: '.implode(', ', $antes[0]['options']),
        ]))->assertSessionHasNoErrors();
        $this->assertSame($antes, $jugo->fresh()->choices);

        // y volver a correr el seeder no pisa el precio nuevo
        $this->seed(SaboresJugoSeeder::class);
        $this->assertSame(4000, $jugo->fresh()->price);
        $this->assertSame(1, Product::where('name', 'like', 'Jugo%')->count());
    }
}
