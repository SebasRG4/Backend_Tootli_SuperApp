<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMonitoringFieldsToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            // La hora en que el repartidor aceptó la orden.
            $table->timestamp('accepted_at')->nullable()->after('delivery_man_id');
            
            // La hora límite calculada para que el repartidor llegue a la tienda.
            $table->timestamp('expected_arrival_at_store')->nullable()->after('accepted_at');
            
            // Guardamos el ETA original (en segundos) que se usó para la asignación.
            $table->integer('assignment_eta')->unsigned()->nullable()->after('expected_arrival_at_store');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['accepted_at', 'expected_arrival_at_store', 'assignment_eta']);
        });
    }
}