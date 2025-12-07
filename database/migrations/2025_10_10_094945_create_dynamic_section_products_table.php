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
        Schema::create('dynamic_section_products', function (Blueprint $table) {
            $table->id();

            // Relación con la tabla 'dynamic_sections'
            $table->unsignedBigInteger('dynamic_section_id');
            $table->foreign('dynamic_section_id')->references('id')->on('dynamic_sections')->onDelete('cascade');

            // Asumiendo que tu tabla de productos se llama 'items' y su PK es 'id'
            $table->unsignedBigInteger('item_id');
            $table->foreign('item_id')->references('id')->on('items')->onDelete('cascade');

            // Se añade un índice único para evitar duplicados
            $table->unique(['dynamic_section_id', 'item_id']);

            // Timestamps no son estrictamente necesarios aquí, pero pueden ser útiles para auditoría.
            // $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dynamic_section_products');
    }
};