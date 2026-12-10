<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway_provider', 30)->nullable()->after('payment_channel');
            $table->string('snap_token')->nullable()->after('gateway_provider');
            $table->string('gateway_transaction_id', 120)->nullable()->after('snap_token');
            $table->json('gateway_payload')->nullable()->after('gateway_transaction_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'gateway_provider',
                'snap_token',
                'gateway_transaction_id',
                'gateway_payload',
            ]);
        });
    }
};
