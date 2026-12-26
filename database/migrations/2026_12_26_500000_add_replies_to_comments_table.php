<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            // Bình luận gốc của cuộc trò chuyện; trống nghĩa là chính nó là bình luận gốc
            $table->foreignId('parent_id')->nullable()->after('user_id')->constrained('comments')->cascadeOnDelete();
            // Bình luận được trả lời, là bình luận gốc hoặc một câu trả lời khác bên dưới nó
            $table->foreignId('reply_to_id')->nullable()->after('parent_id')->constrained('comments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to_id');
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
