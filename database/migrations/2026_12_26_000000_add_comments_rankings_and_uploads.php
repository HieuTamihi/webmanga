<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });
        // Trước đây tài khoản nào cũng vào được trang quản trị, nên giữ quyền cho các tài khoản đã có
        DB::table('users')->update(['is_admin' => true]);

        Schema::table('settings', function (Blueprint $table) {
            $table->text('about')->nullable()->after('logo');
            $table->text('drive_refresh_token')->nullable()->after('about');
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manga_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 50);
            $table->text('body')->nullable();
            $table->string('sticker', 30)->nullable();
            $table->timestamps();
        });

        // Lượt đọc theo từng ngày, dùng cho bảng xếp hạng ngày / tháng / năm
        Schema::create('manga_daily_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manga_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            $table->unsignedInteger('views')->default(0);
            $table->unique(['manga_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manga_daily_views');
        Schema::dropIfExists('comments');
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn(['about', 'drive_refresh_token']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
