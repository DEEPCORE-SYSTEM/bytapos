<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $duplicates = DB::table('reference_counts')
                ->select('business_id', 'ref_type')
                ->selectRaw('MIN(id) AS keep_id, MAX(ref_count) AS max_count')
                ->groupBy('business_id', 'ref_type')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicates as $counter) {
                DB::table('reference_counts')->where('id', $counter->keep_id)
                    ->update(['ref_count' => $counter->max_count]);

                DB::table('reference_counts')
                    ->where('business_id', $counter->business_id)
                    ->where('ref_type', $counter->ref_type)
                    ->where('id', '!=', $counter->keep_id)
                    ->delete();
            }
        });

        Schema::table('reference_counts', function (Blueprint $table) {
            $table->unique(['business_id', 'ref_type'], 'reference_counts_business_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reference_counts', function (Blueprint $table) {
            $table->dropUnique('reference_counts_business_type_unique');
        });
    }
};
