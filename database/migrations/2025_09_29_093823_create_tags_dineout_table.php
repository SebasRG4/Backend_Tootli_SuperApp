<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tags_dineout', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name')->nullable(false);
            $table->string('slug')->nullable(false)->index();
            $table->string('category')->nullable(); // 'feature','cuisine','service','diet','accessibility'...
            $table->text('description')->nullable();
            $table->unsignedBigInteger('canonical_tag_id')->nullable(); // para merges/aliases si lo necesitas
            $table->timestamps();

            $table->unique(['slug']); // evita duplicados exactos por slug
            // FK a la misma tabla para aliases/merge
            $table->foreign('canonical_tag_id')->references('id')->on('tags_dineout')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tags_dineout');
    }
};