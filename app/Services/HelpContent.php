<?php

namespace App\Services;

use App\Models\HelpArticle;
use App\Models\HelpPage;
use App\Models\HelpTopic;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class HelpContent
{
    private const TOPICS = [
        'getting-started' => ['Getting started', 'How can I register my company?'],
        'quotations' => ['Quotes and pricing', 'Can I request a quotation?', 'Do you offer customized packaging?'],
        'ordering' => ['Orders', 'How can I purchase products?', 'Can I buy from multiple categories?', 'Can my team approve purchase requests?'],
        'delivery' => ['Delivery and storage', 'Can I store purchased products in your warehouse?', 'What is the delivery time?'],
        'suppliers' => ['Selling on Mawrid', 'How can I register as a supplier?'],
        'other' => ['Other questions'],
    ];

    private ?bool $available = null;

    public function available(): bool
    {
        return $this->available ??= Schema::hasTable('help_pages')
            && Schema::hasTable('help_topics') && Schema::hasTable('help_articles');
    }

    public function get(array $homepage): array
    {
        if (! $this->available()) {
            return $this->legacySettings($homepage);
        }

        $page = HelpPage::findOrFail(1)->only(['heading_en', 'heading_ar', 'intro_en', 'intro_ar', 'image']);
        $page['topics'] = HelpTopic::where('published', true)->orderBy('position')->orderBy('id')
            ->get()->keyBy('code')->map(fn (HelpTopic $topic) => $topic->only(['label_en', 'label_ar']))->all();

        return $page;
    }

    public function publishedArticles(array $homepage): Collection
    {
        if (! $this->available()) {
            $topics = $this->legacySettings($homepage)['topics'];

            return collect($homepage['sections']['faqs'])
                ->filter(fn (array $faq) => $faq['active'] ?? true)
                ->map(fn (array $faq, $index) => [...$faq, 'id' => $faq['id'] ?? $index, 'topic' => $this->legacyTopicFor($faq, $topics)]);
        }

        return HelpArticle::query()
            ->join('help_topics', 'help_topics.id', '=', 'help_articles.help_topic_id')
            ->where('help_articles.published', true)
            ->where('help_topics.published', true)
            ->orderBy('help_articles.position')->orderBy('help_articles.id')
            ->get(['help_articles.id', 'help_articles.title_en', 'help_articles.title_ar', 'help_articles.text_en', 'help_articles.text_ar', 'help_topics.code as topic'])
            ->map(fn (HelpArticle $article) => $article->only(['id', 'title_en', 'title_ar', 'text_en', 'text_ar', 'topic']));
    }

    public function legacySettings(array $homepage): array
    {
        $intro = 'Find answers about buying on Mawrid, from requesting a quote to arranging delivery.';
        $defaults = [
            'heading_en' => 'How can we help?', 'heading_ar' => __('How can we help?', [], 'ar'),
            'intro_en' => $intro, 'intro_ar' => __($intro, [], 'ar'), 'image' => null,
        ];

        $topics = [];
        foreach (self::TOPICS as $key => [$label]) {
            $topics[$key] = [
                'label_en' => $label, 'label_ar' => __($label, [], 'ar'),
                'position' => $key === 'other' ? 999 : count($topics) * 10,
            ];
        }

        $help = ($homepage['help'] ?? []) + $defaults;
        $help['topics'] = ($help['topics'] ?? $topics) + ['other' => $topics['other']];
        uasort($help['topics'], fn (array $first, array $second) => $first['position'] <=> $second['position']);

        return $help;
    }

    public function legacyTopicFor(array $faq, array $topics): string
    {
        if (isset($faq['topic'])) {
            return isset($topics[$faq['topic']]) ? $faq['topic'] : 'other';
        }
        foreach (self::TOPICS as $key => $definition) {
            if (isset($topics[$key]) && in_array($faq['title_en'], array_slice($definition, 1), true)) {
                return $key;
            }
        }

        return 'other';
    }
}
