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
        Schema::table('voucher_values', function (Blueprint $table) {
            $table->foreignId(column: 'voucher_id')->nullable()->constrained('vouchers')->onDelete('cascade');
            $table->string(column: 'voucher_code')->nullable();
            $table->integer(column: 'limit_day')->default(30);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voucher_values', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->dropColumn('voucher_id');
            $table->dropColumn('voucher_code');
            $table->dropColumn('limit_day');
        });
    }
};
