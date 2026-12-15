<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('customer_name')->nullable();     // quien está a cargo del pedido
            $t->string('phone', 40)->nullable();
            $t->string('delivery_type', 10)->nullable(); // retiro | envio
            $t->text('address')->nullable();
            $t->string('scheduled_time', 5)->nullable(); // HH:MM
            $t->date('delivery_date')->index();
            $t->string('status', 20)->default('nuevo')->index();
            $t->boolean('paid')->default(false);
            $t->text('notes')->nullable();
            $t->text('raw_text')->nullable();            // mensaje original pegado de WhatsApp
            $t->string('source', 10)->default('manual'); // manual | web (carta digital)
            $t->timestamp('delivered_at')->nullable();   // cuándo se retiró / despachó
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('category', 20);               // ensalada, caliente, wrap, tarta, postre, bebida, plan
            $t->string('name');                       // nombre completo: "Ensalada Ibérica"
            $t->string('aliases');                    // palabras que reconoce, separadas por |
            $t->unsignedInteger('price')->default(0); // en pesos
            $t->text('description')->nullable();      // texto libre (tartas, postre…)
            $t->json('ingredients')->nullable();      // ["Pollo","Queso",…]: el cliente puede quitarlos
            $t->json('choices')->nullable();          // [{"label":"Base","options":["Arroz","Fideo"]}]
            $t->boolean('active')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('quantity')->default(1);
            $t->unsignedInteger('unit_price')->default(0); // precio al momento del pedido
            $t->string('notes')->nullable();               // "sin tomate", cambios de ingredientes
            $t->string('name');
            $t->boolean('done')->default(false);         // "ya salió" de cocina
            $t->timestamp('done_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('products');
        Schema::dropIfExists('orders');
    }
};
