<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Để trống khi bình luận ở trang truyện; xoá chương thì bình luận vẫn còn ở trang truyện
        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('chapter_id')->nullable()->after('manga_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chapter_id');
        });
    }
};
