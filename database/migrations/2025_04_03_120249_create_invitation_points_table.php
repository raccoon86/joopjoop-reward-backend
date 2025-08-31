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
        Schema::create('invitation_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained('invitations')->onDelete('cascade')->comment('초대 ID');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade')->comment('초대자 ID');
            $table->foreignId('invited_user_id')->constrained('users')->onDelete('cascade')->comment('초대된 사용자 ID');
            $table->foreignId('mission_id')->nullable()->constrained('missions')->onDelete('set null')->comment('미션 ID');
            $table->integer('points')->default(1)->comment('포인트');
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('invited_user_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitation_points');
    }
};
