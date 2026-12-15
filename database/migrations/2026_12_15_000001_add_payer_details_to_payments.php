<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('upi_id', 100)->nullable()->after('reference');            // method = upi: the payer's UPI id
            $table->string('bank_name', 100)->nullable()->after('upi_id');            // method = bank_transfer
            $table->string('account_holder', 150)->nullable()->after('bank_name');
            $table->char('account_last4', 4)->nullable()->after('account_holder');    // never the full account number
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['upi_id', 'bank_name', 'account_holder', 'account_last4']);
        });
    }
};
