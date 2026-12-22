<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedInteger('price')->default(0);   // costo de envio en pesos
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });

        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedBigInteger('delivery_zone_id')->nullable()->after('neighborhood');
            $t->string('delivery_zone_name')->nullable()->after('delivery_zone_id'); // se guarda el nombre: si cambia la zona, el pedido no se mueve
            $t->unsignedInteger('delivery_fee')->default(0)->after('delivery_zone_name');
        });

        Schema::table('cash_closings', function (Blueprint $t) {
            $t->unsignedBigInteger('delivery_fee_total')->default(0)->after('envio_total');
        });

        // zonas de Catamarca capital (se editan despues desde Configuraciones)
        $now = now();
        foreach ([
            ['Casco céntrico', 1800],
            ['De la avenida a 3 cuadras (aprox.)', 2000],
            ['A 6 cuadras (aprox.)', 2300],
            ['A 10 cuadras (aprox.)', 2500],
            ['A 15 cuadras (aprox.)', 2800],
            ['A 20 cuadras (aprox.)', 3000],
        ] as $i => [$name, $price]) {
            DB::table('delivery_zones')->insert(['name' => $name, 'price' => $price, 'sort' => $i + 1, 'active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::table('cash_closings', function (Blueprint $t) {
            $t->dropColumn('delivery_fee_total');
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->dropColumn(['delivery_zone_id', 'delivery_zone_name', 'delivery_fee']);
        });
        Schema::dropIfExists('delivery_zones');
    }
};
