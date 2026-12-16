<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_closings', function (Blueprint $t) {
            $t->id();
            $t->date('closing_date')->unique();               // dia que se cierra (uno por dia)
            $t->unsignedInteger('orders_count')->default(0);  // pedidos entregados
            $t->unsignedInteger('units')->default(0);         // platos vendidos
            $t->unsignedBigInteger('total')->default(0);      // total vendido
            $t->unsignedBigInteger('paid_total')->default(0); // cobrado
            $t->unsignedBigInteger('pending_total')->default(0); // por cobrar
            $t->unsignedInteger('retiro_count')->default(0);
            $t->unsignedBigInteger('retiro_total')->default(0);
            $t->unsignedInteger('envio_count')->default(0);
            $t->unsignedBigInteger('envio_total')->default(0);
            $t->unsignedInteger('web_count')->default(0);
            $t->unsignedInteger('manual_count')->default(0);
            $t->unsignedInteger('cancelled_count')->default(0);
            $t->unsignedInteger('open_count')->default(0);    // pedidos del dia sin entregar al momento del cierre
            $t->unsignedBigInteger('open_total')->default(0);
            $t->text('notes')->nullable();
            $t->json('detail')->nullable();                   // lista de pedidos del dia, tal como estaban al cerrar
            $t->unsignedSmallInteger('times_closed')->default(1);
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('cash_closing_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('cash_closing_id')->constrained()->cascadeOnDelete();
            $t->string('category', 20)->nullable();
            $t->string('name');
            $t->unsignedInteger('quantity')->default(0);
            $t->unsignedBigInteger('total')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_closing_items');
        Schema::dropIfExists('cash_closings');
    }
};
