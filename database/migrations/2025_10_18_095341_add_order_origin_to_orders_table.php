<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('orders', function (Blueprint $table) {
        // Añadimos la nueva columna después de 'order_type' para mantener el orden.
        // La hacemos 'nullable' para no afectar a las órdenes antiguas que ya existen.
        $table->string('order_origin')->nullable()->after('order_type');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down()
{
    Schema::table('orders', function (Blueprint $table) {
        $table->dropColumn('order_origin');
    });
}
};
