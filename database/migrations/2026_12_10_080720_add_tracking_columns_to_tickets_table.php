<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kolom petugas_id dan selesai_at sudah ada di tabel tickets, jadi hanya dua kolom ini yang ditambah.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('diambil_at')->nullable();
            $table->unsignedBigInteger('pelapor_message_id')->nullable(); // id pesan pelacak di chat pelapor
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['diambil_at', 'pelapor_message_id']);
        });
    }
};