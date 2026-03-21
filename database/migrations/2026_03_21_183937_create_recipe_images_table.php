<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipe_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->string('disk');
            $table->string('path');
            $table->string('thumb_path');
            $table->string('alt')->nullable();
            $table->string('mime_type');
            $table->unsignedInteger('size');
            $table->unsignedMediumInteger('width');
            $table->unsignedMediumInteger('height');
            $table->unsignedSmallInteger('position')->default(1);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['recipe_id', 'is_primary']);
            $table->index(['recipe_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_images');
    }
};
