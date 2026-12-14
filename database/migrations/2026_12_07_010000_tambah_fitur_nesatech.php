<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('foto_profil')->nullable();
            $table->string('otp_hash')->nullable();
            $table->timestamp('otp_berakhir')->nullable();
            $table->timestamp('otp_dikirim')->nullable();
            $table->unsignedTinyInteger('otp_percobaan')->default(0);
        });
        Schema::table('undangan', function (Blueprint $table) {
            $table->string('musik')->nullable();
            $table->text('pesan_tamu')->nullable();
            $table->string('foto_sampul')->nullable();
            $table->string('foto_pria')->nullable();
            $table->string('foto_wanita')->nullable();
        });
        Schema::table('tamu', function (Blueprint $table) {
            $table->timestamp('terkirim_pada')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('tamu', fn (Blueprint $table) => $table->dropColumn('terkirim_pada'));
        Schema::table('undangan', fn (Blueprint $table) => $table->dropColumn(['musik','pesan_tamu','foto_sampul','foto_pria','foto_wanita']));
        Schema::table('pengguna', fn (Blueprint $table) => $table->dropColumn(['foto_profil','otp_hash','otp_berakhir','otp_dikirim','otp_percobaan']));
    }
};
