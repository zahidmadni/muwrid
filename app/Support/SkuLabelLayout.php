<?php

namespace App\Support;

final class SkuLabelLayout
{
    public const MAX_LABELS = 2000;
    public const MIN_MODULE = 0.19;
    public const PAPER_MARGIN = 8;
    public const LABEL_GAP = 2;

    public const DEFAULTS = [
        'width' => 50, 'height' => 30, 'paper' => 'a4', 'barcode_height' => 9,
        'alignment' => 'center', 'margin' => 2, 'copies' => 1,
        'show_name' => true, 'show_sku' => false, 'show_logo' => false, 'show_text' => true,
    ];

    public static function headerHeight(array $settings): int
    {
        return ($settings['show_name'] ? 7 : 0)
            + ($settings['show_sku'] ? 4 : 0)
            + ($settings['show_logo'] ? 6 : 0)
            + ($settings['show_text'] ? 4 : 0);
    }

    public static function fits(array $settings, array $barcode): bool
    {
        return ($settings['width'] - 2 * $settings['margin']) / $barcode['width'] >= self::MIN_MODULE;
    }

    public static function sheet(array $settings): array
    {
        if ($settings['paper'] === 'thermal') {
            return [1, 1];
        }

        return array_map(
            fn ($paper, $label) => (int) floor(($paper - 2 * self::PAPER_MARGIN + self::LABEL_GAP) / ($label + self::LABEL_GAP)),
            [210, 297],
            [$settings['width'], $settings['height']],
        );
    }
}
