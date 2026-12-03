<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A promo code now has a validity window (start/end) and can be assigned
 * to a single client — "en cours de validité et non encore affecté" is
 * exactly [valid_from, valid_until] containing now() AND user_id null.
 * used_at marks it as spent (single-use): once applied to an order, it
 * cannot be applied to another one, even before valid_until.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->dateTime('valid_from')->nullable()->after('code');
            $table->dateTime('valid_until')->nullable()->after('valid_from');
            $table->foreignId('user_id')->nullable()->after('valid_until')->constrained()->nullOnDelete();
            $table->dateTime('used_at')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['valid_from', 'valid_until', 'used_at']);
        });
    }
};
