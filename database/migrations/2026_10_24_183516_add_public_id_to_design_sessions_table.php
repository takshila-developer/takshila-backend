<?php

use App\Models\DesignSession;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('design_sessions', function (Blueprint $table) {
            $table->string('public_id', 8)->nullable()->unique()->after('id');
        });

        $rows = DB::table('design_sessions')->select('id')->orderBy('id')->get();
        foreach ($rows as $row) {
            DB::table('design_sessions')
                ->where('id', $row->id)
                ->update(['public_id' => DesignSession::generatePublicId()]);
        }
    }

    public function down(): void
    {
        Schema::table('design_sessions', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }
};
