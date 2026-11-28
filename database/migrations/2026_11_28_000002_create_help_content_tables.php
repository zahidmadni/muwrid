<?php

use App\Services\HelpContent;
use App\Services\HomepageContent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_pages', function (Blueprint $table) {
            $table->id();
            $table->string('heading_en', 180);
            $table->string('heading_ar', 180);
            $table->string('intro_en', 500);
            $table->string('intro_ar', 500);
            $table->string('image')->nullable();
            $table->timestamps();
        });

        Schema::create('help_topics', function (Blueprint $table) {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('label_en', 100);
            $table->string('label_ar', 100);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('published')->default(false);
            $table->timestamps();
        });

        Schema::create('help_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('help_topic_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title_en', 180);
            $table->string('title_ar', 180);
            $table->text('text_en')->nullable();
            $table->text('text_ar')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('published')->default(false);
            $table->timestamps();
        });

        $homepage = app(HomepageContent::class)->get();
        $helpContent = app(HelpContent::class);
        $help = $helpContent->legacySettings($homepage);
        $timestamps = ['created_at' => now(), 'updated_at' => now()];

        DB::transaction(function () use ($homepage, $helpContent, $help, $timestamps) {
            DB::table('help_pages')->insert([
                'id' => 1, 'heading_en' => $help['heading_en'], 'heading_ar' => $help['heading_ar'],
                'intro_en' => $help['intro_en'], 'intro_ar' => $help['intro_ar'], 'image' => $help['image'],
            ] + $timestamps);

            $ids = [];
            foreach ($help['topics'] as $code => $topic) {
                $ids[$code] = DB::table('help_topics')->insertGetId([
                    'code' => $code, 'label_en' => $topic['label_en'], 'label_ar' => $topic['label_ar'],
                    'position' => $topic['position'], 'published' => true,
                ] + $timestamps);
            }

            $faqs = collect($homepage['sections']['faqs'])
                ->sortBy(fn (array $faq, int $index) => $faq['position'] ?? $index)
                ->values();
            $position = 0;
            foreach ($faqs as $faq) {
                $topic = $helpContent->legacyTopicFor($faq, $help['topics']);
                DB::table('help_articles')->insert([
                    'help_topic_id' => $ids[$topic], 'title_en' => $faq['title_en'], 'title_ar' => $faq['title_ar'],
                    'text_en' => $faq['text_en'] ?? null, 'text_ar' => $faq['text_ar'] ?? null,
                    'position' => ++$position, 'published' => $faq['active'] ?? true,
                ] + $timestamps);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_articles');
        Schema::dropIfExists('help_topics');
        Schema::dropIfExists('help_pages');
    }
};
