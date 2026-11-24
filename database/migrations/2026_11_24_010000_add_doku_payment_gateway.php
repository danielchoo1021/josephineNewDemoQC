<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddDokuPaymentGateway extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds DOKU as the 5th payment gateway (switched off, no keys) and a column to
     * remember the DOKU checkout id of an order. Keys are entered in the admin
     * Payment Gateway setting page: param = Client ID (Brand ID), param_1 = Secret Key,
     * param_2 = API Key, param_3 = environment (sandbox / production).
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('setting_payment_gateway')
            && !DB::table('setting_payment_gateway')->where('id', 5)->exists()) {
            DB::table('setting_payment_gateway')->insert([
                'id' => 5,
                'name' => 'DOKU',
                'param_3' => 'sandbox',
                'status' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!Schema::hasColumn('transactions', 'doku_checkout_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('doku_checkout_id', 191)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('setting_payment_gateway')->where('id', 5)->where('name', 'DOKU')->delete();

        if (Schema::hasColumn('transactions', 'doku_checkout_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('doku_checkout_id');
            });
        }
    }
}
