<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            // envio fuera de las zonas: el costo se coordina por WhatsApp y despues se carga en el panel
            $t->boolean('fee_pending')->default(false)->after('delivery_fee');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('fee_pending'));
    }
};
