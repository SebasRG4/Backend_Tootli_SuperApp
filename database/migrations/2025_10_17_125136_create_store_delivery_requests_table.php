<?php 

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Definimos la clase con el nombre que Laravel espera
class CreateStoreDeliveryRequestsTable extends Migration
{
    public function up()
    {
        Schema::create('store_delivery_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores'); // La tienda que solicita
            $table->foreignId('order_id')->constrained('orders'); // La orden que se crea para el repartidor

            // --- Información del Destino (Cliente Final) ---
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->text('destination_address');
            $table->decimal('destination_latitude', 10, 7);
            $table->decimal('destination_longitude', 10, 7);

            // --- Información del Paquete ---
            $table->string('item_description'); // Ej: "2 Pizzas Familiares", "Documentos Importantes"
            $table->text('special_instructions')->nullable(); // Ej: "Preguntar por Ana, frágil"

            // --- Estado y Costo ---
            $table->enum('status', ['pending', 'searching', 'assigned', 'delivered', 'cancelled'])->default('pending');
            $table->decimal('delivery_fee', 8, 2); // El costo que pagará la tienda por el envío

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('store_delivery_requests');
    }
}; // <-- El punto y coma final cambia de lugar