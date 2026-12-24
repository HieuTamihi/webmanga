<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mangas', function (Blueprint $table) {
            $table->string('author')->nullable()->after('title');
            $table->string('status', 20)->default('ongoing')->index()->after('file_path');
            $table->unsignedBigInteger('views')->default(0)->index()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('mangas', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['views']);
            $table->dropColumn(['author', 'status', 'views']);
        });
    }
};
