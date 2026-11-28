<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('help_articles')) {
            return;
        }

        DB::transaction(function () {
            DB::table('help_articles')->orderBy('position')->orderBy('id')->get(['id'])
                ->values()->each(function ($article, int $index) {
                    DB::table('help_articles')->where('id', $article->id)->update(['position' => $index + 1]);
                });
        });
    }

    public function down(): void
    {
        // Position numbers are editorial ordering data. They are intentionally not reversed.
    }
};
