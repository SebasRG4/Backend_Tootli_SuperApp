<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCouponTypeToDiscountsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('discounts', function (Blueprint $table) {
            // Añadimos la columna 'coupon_type'
            // Usamos un ENUM para restringir los valores a los que necesitamos.
            // Por defecto, todos los descuentos existentes serán 'delivery'.
            $table->enum('coupon_type', ['delivery', 'dine_out'])->default('delivery')->after('store_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('discounts', function (Blueprint $table) {
            $table->dropColumn('coupon_type');
        });
    }
}