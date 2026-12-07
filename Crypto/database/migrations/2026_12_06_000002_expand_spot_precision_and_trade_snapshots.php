<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->decimal('balance', 24, 8)->default(0)->change();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('amount', 24, 8)->change();
            $table->decimal('unit_price', 24, 8)->nullable();
            $table->decimal('quote_amount', 24, 8)->nullable();
            $table->string('quote_currency', 12)->nullable();
            $table->decimal('fee_amount', 24, 8)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['unit_price', 'quote_amount', 'quote_currency', 'fee_amount']);
        });
        // Keep the widened decimal columns on rollback to avoid truncating values written at 8 places.
    }
};
