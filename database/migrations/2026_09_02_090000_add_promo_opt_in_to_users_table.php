<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('promo_email_opt_in')->default(false)->after('new_releases_sms_opt_in');
            $table->boolean('promo_sms_opt_in')->default(false)->after('promo_email_opt_in');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['promo_email_opt_in', 'promo_sms_opt_in']);
        });
    }
};
