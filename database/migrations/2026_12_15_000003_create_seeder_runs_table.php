<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seeder_runs', function (Blueprint $t) {
            $t->string('seeder')->primary();   // clase del seeder ya corrido en esta base
            $t->timestamp('ran_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seeder_runs');
    }
};
