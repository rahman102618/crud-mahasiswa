<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('undangan','aktif_sampai')) {
            Schema::table('undangan', fn(Blueprint $t) => $t->dateTime('aktif_sampai')->nullable());
        }
        DB::table('undangan')->where('terbit',true)->whereNull('aktif_sampai')->orderBy('id_undangan')->chunkById(100,function($rows){
            foreach($rows as $row) DB::table('undangan')->where('id_undangan',$row->id_undangan)->update(['aktif_sampai'=>Carbon::parse($row->created_at ?? now())->addYearNoOverflow()]);
        },'id_undangan');
    }
    public function down(): void { Schema::table('undangan',fn(Blueprint $t)=>$t->dropColumn('aktif_sampai')); }
};
