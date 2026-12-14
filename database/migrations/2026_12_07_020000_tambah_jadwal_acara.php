<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('acara', function (Blueprint $table) {
            $table->increments('id_acara');
            $table->unsignedInteger('id_undangan');
            $table->foreign('id_undangan')->references('id_undangan')->on('undangan')->cascadeOnDelete();
            $table->string('nama_acara',150);
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai')->nullable();
            $table->string('lokasi',150);
            $table->string('alamat',255);
            $table->string('link_maps',255)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('acara'); }
};
