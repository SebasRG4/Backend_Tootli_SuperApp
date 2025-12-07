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
        // Creamos la tabla con un nombre específico para nuestro flujo
        Schema::create('dineout_payment_approvals', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('store_id')->constrained('stores')->onDelete('cascade');
            
            $table->decimal('amount', 24, 2);
            
            // Los estados que realmente necesitamos para este flujo
            $table->enum('status', ['pending', 'approved', 'cancelled', 'completed', 'failed'])->default('pending');
            
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dineout_payment_approvals');
    }
};