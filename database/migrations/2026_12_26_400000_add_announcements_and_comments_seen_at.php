<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('body', 300);
            $table->string('link', 500)->nullable();
            $table->timestamps();
        });
        // Lần gần nhất quản trị viên mở trang bình luận, để đếm số bình luận mới
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('comments_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('comments_seen_at');
        });
        Schema::dropIfExists('announcements');
    }
};
