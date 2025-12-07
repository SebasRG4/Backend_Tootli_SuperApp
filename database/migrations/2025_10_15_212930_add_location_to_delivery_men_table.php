<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            // AÑADIMOS LAS NUEVAS COLUMNAS
            $table->decimal('latitude', 10, 8)->nullable()->after('zone_id');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            // DEFINIMOS CÓMO REVERTIR LOS CAMBIOS
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};