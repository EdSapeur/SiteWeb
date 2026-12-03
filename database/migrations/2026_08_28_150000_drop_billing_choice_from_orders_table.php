<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Billing is no longer a choice: every order is now invoiced by email to
 * the customer's account address, so the postal-billing columns added in
 * the previous migration are removed again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'billing_by_email', 'billing_by_post', 'billing_first_name',
                'billing_last_name', 'billing_address', 'billing_postal_code', 'billing_city',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('billing_by_email')->default(true)->after('city');
            $table->boolean('billing_by_post')->default(false)->after('billing_by_email');
            $table->string('billing_first_name')->nullable()->after('billing_by_post');
            $table->string('billing_last_name')->nullable()->after('billing_first_name');
            $table->string('billing_address')->nullable()->after('billing_last_name');
            $table->string('billing_postal_code')->nullable()->after('billing_address');
            $table->string('billing_city')->nullable()->after('billing_postal_code');
        });
    }
};
