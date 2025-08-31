<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 기존 enum 타입을 변경하기 위해 임시로 string 타입으로 변경
        Schema::table('shop_contracts', function (Blueprint $table) {
            $table->string('status_temp')->default('pending')->after('status');
        });

        // 기존 값을 새로운 값으로 변환하여 임시 컬럼에 저장
        DB::table('shop_contracts')->where('status', 'ready')->update(['status_temp' => 'pending']);
        DB::table('shop_contracts')->where('status', 'start')->update(['status_temp' => 'active']);
        DB::table('shop_contracts')->where('status', 'stop')->update(['status_temp' => 'suspended']);
        DB::table('shop_contracts')->where('status', 'end')->update(['status_temp' => 'expired']);

        // 기존 status 컬럼 삭제
        Schema::table('shop_contracts', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        // 임시 컬럼을 status 컬럼으로 이름 변경
        Schema::table('shop_contracts', function (Blueprint $table) {
            $table->renameColumn('status_temp', 'status');
        });

        // status 컬럼을 enum 타입으로 변경
        DB::statement("ALTER TABLE shop_contracts MODIFY COLUMN status ENUM('pending', 'active', 'suspended', 'expired') NOT NULL DEFAULT 'pending'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 기존 enum 타입을 변경하기 위해 임시로 string 타입으로 변경
        Schema::table('shop_contracts', function (Blueprint $table) {
            $table->string('status_temp')->default('ready')->after('status');
        });

        // 새로운 값을 기존 값으로 변환하여 임시 컬럼에 저장
        DB::table('shop_contracts')->where('status', 'pending')->update(['status_temp' => 'ready']);
        DB::table('shop_contracts')->where('status', 'active')->update(['status_temp' => 'start']);
        DB::table('shop_contracts')->where('status', 'suspended')->update(['status_temp' => 'stop']);
        DB::table('shop_contracts')->where('status', 'expired')->update(['status_temp' => 'end']);

        // 기존 status 컬럼 삭제
        Schema::table('shop_contracts', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        // 임시 컬럼을 status 컬럼으로 이름 변경
        Schema::table('shop_contracts', function (Blueprint $table) {
            $table->renameColumn('status_temp', 'status');
        });

        // status 컬럼을 enum 타입으로 변경
        DB::statement("ALTER TABLE shop_contracts MODIFY COLUMN status ENUM('ready', 'start', 'end', 'stop') NOT NULL DEFAULT 'ready'");
    }
};
