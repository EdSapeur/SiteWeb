<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offsite_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offsite_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->decimal('unit_price', 8, 2);
            $table->unsignedInteger('qty');
            $table->decimal('line_total', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offsite_order_items');
    }
};
