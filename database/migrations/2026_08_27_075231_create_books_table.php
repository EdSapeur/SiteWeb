<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->unsignedInteger('pages')->nullable();
            $table->decimal('price', 8, 2)->nullable();
            $table->string('isbn')->nullable();
            $table->text('synopsis')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('back_cover_path')->nullable();
            $table->enum('status', ['disponible', 'a_paraitre', 'epuise'])->default('disponible');
            $table->boolean('is_new')->default(false);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(20);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
