<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_zones', function (Blueprint $t) {
            $t->unsignedInteger('radius_m')->nullable()->after('price');   // hasta donde llega la zona (metros desde el centro)
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->decimal('lat', 10, 7)->nullable()->after('neighborhood');  // punto que marco el cliente en el mapa
            $t->decimal('lng', 10, 7)->nullable()->after('lat');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['lat', 'lng']));
        Schema::table('delivery_zones', fn (Blueprint $t) => $t->dropColumn('radius_m'));
    }
};
