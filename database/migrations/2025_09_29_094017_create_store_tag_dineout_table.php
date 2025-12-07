<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('store_tag_dineout', function (Blueprint $table) {
            $table->unsignedBigInteger('store_id');
            $table->unsignedBigInteger('tag_id'); // referencia a tags_dineout.id
            $table->unsignedBigInteger('added_by')->nullable();
            $table->smallInteger('weight')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->enum('source', ['manual','auto'])->default('manual');
            $table->float('confidence', 5, 4)->nullable();
            $table->timestamps();

            $table->primary(['store_id', 'tag_id']);
            $table->index('tag_id');
            $table->foreign('store_id')->references('id')->on('stores')->onDelete('cascade');
            $table->foreign('tag_id')->references('id')->on('tags_dineout')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('store_tag_dineout');
    }
};