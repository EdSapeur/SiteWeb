<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('sap_awarded')->nullable()->after('discount');
            $table->timestamp('sap_awarded_at')->nullable()->after('sap_awarded');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['sap_awarded', 'sap_awarded_at']);
        });
    }
};
