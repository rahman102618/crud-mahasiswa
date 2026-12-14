<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('undangan', 'aktif_sampai')) {
            Schema::table('undangan', fn (Blueprint $t) => $t->dateTime('aktif_sampai')->nullable());
        }
        DB::table('undangan')->where('terbit', true)->whereNull('aktif_sampai')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('undangan')->where('id_undangan', $row->id_undangan)
                        ->whereNull('aktif_sampai')->update([
                            'aktif_sampai' => Carbon::parse($row->created_at ?? now())->addYearNoOverflow(),
                        ]);
                }
            }, 'id_undangan');
    }
    // Kolom ini milik migration 030000. Rollback perbaikan tidak menghapus data.
    public function down(): void {}
};
