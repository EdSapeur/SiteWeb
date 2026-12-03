<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shipping address becomes optional (retrait sur place has none), and
 * billing is now its own choice: by email and/or to a postal address,
 * snapshotted here like the shipping address already is.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('first_name')->nullable()->change();
            $table->string('last_name')->nullable()->change();
            $table->string('address')->nullable()->change();
            $table->string('postal_code')->nullable()->change();
            $table->string('city')->nullable()->change();

            $table->boolean('billing_by_email')->default(true)->after('city');
            $table->boolean('billing_by_post')->default(false)->after('billing_by_email');
            $table->string('billing_first_name')->nullable()->after('billing_by_post');
            $table->string('billing_last_name')->nullable()->after('billing_first_name');
            $table->string('billing_address')->nullable()->after('billing_last_name');
            $table->string('billing_postal_code')->nullable()->after('billing_address');
            $table->string('billing_city')->nullable()->after('billing_postal_code');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'billing_by_email', 'billing_by_post', 'billing_first_name',
                'billing_last_name', 'billing_address', 'billing_postal_code', 'billing_city',
            ]);

            $table->string('first_name')->nullable(false)->change();
            $table->string('last_name')->nullable(false)->change();
            $table->string('address')->nullable(false)->change();
            $table->string('postal_code')->nullable(false)->change();
            $table->string('city')->nullable(false)->change();
        });
    }
};
