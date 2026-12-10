<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telegram_link_code', 32)->nullable()->unique();
            $table->boolean('is_agent')->default(false);
            $table->string('outlet')->nullable();
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->string('telegram_photo_file_id')->nullable();
            $table->unsignedBigInteger('telegram_team_message_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['telegram_photo_file_id', 'telegram_team_message_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telegram_link_code']);
            $table->dropColumn(['telegram_link_code', 'is_agent', 'outlet']);
        });
    }
};
