<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            // Añadimos la columna 'suspended_until' de tipo DATETIME.
            // Puede ser NULL, para los bloqueos indefinidos.
            // La colocamos después de la columna 'status' para mantener el orden lógico.
            $table->dateTime('suspended_until')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('delivery_men', function (Blueprint $table) {
            // Esto permite revertir la migración si es necesario.
            $table->dropColumn('suspended_until');
        });
    }
};