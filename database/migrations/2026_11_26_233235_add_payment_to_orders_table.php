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
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_status', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente')->after('status');
            $table->string('mp_preference_id')->nullable()->after('payment_status');
            $table->string('mp_payment_id')->nullable()->after('mp_preference_id');
            $table->timestamp('paid_at')->nullable()->after('mp_payment_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'mp_preference_id', 'mp_payment_id', 'paid_at']);
        });
    }
};
