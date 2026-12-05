<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $recommended = DB::table('pricing_plans')->where('featured', true)
            ->orderByDesc('published')->orderBy('position')->orderBy('id')->value('id');

        if ($recommended !== null) {
            DB::table('pricing_plans')->where('featured', true)->where('id', '!=', $recommended)
                ->update(['featured' => false]);
        }

        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->unsignedTinyInteger('recommendation_slot')
                ->virtualAs('case when featured then 1 else null end');
            $table->unique('recommendation_slot');
        });
    }

    public function down(): void
    {
        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->dropUnique(['recommendation_slot']);
        });
        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->dropColumn('recommendation_slot');
        });
    }
};
