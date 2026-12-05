<?php

namespace App\Support;

final class SkuBarcode
{
    // ISO/IEC 15417 symbol widths in codeword order. The stop has seven elements.
    private const PATTERNS = [
        '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213',
        '221312','231212','112232','122132','122231','113222','123122','123221','223211','221132',
        '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211',
        '212123','212321','232121','111323','131123','131321','112313','132113','132311','211313',
        '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331',
        '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111',
        '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214',
        '112412','122114','122411','142112','142211','241211','221114','413111','241112','134111',
        '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141',
        '214121','412121','111143','111341','131141','114113','114311','411113','411311','113141',
        '114131','311141','411131','211412','211214','211232','2331112',
    ];

    public static function encode(string $sku): ?array
    {
        if (! preg_match('/^[\x20-\x7e]+$/D', $sku)) {
            return null;
        }

        $words = self::codewords($sku);
        $checksum = $words[0];
        foreach (array_slice($words, 1, preserve_keys: true) as $position => $word) {
            $checksum += $position * $word;
        }

        $position = 10;
        $bars = [];
        foreach ([...$words, $checksum % 103, 106] as $word) {
            foreach (str_split(self::PATTERNS[$word]) as $element => $width) {
                if ($element % 2 === 0) {
                    $bars[] = [$position, (int) $width];
                }
                $position += (int) $width;
            }
        }

        return ['width' => $position + 10, 'bars' => $bars];
    }

    private static function codewords(string $sku): array
    {
        $length = strlen($sku);
        $numeric = strspn($sku, '0123456789') >= 4;
        $words = [$numeric ? 105 : 104];

        for ($i = 0; $i < $length;) {
            $digits = strspn($sku, '0123456789', $i);
            if ($numeric && $digits < 2) {
                $words[] = 100;
                $numeric = false;
            } elseif (! $numeric && $digits >= ($i + $digits === $length ? 4 : 6) && $digits % 2 === 0) {
                $words[] = 99;
                $numeric = true;
            }

            if ($numeric) {
                $words[] = (int) substr($sku, $i, 2);
                $i += 2;
            } else {
                $words[] = ord($sku[$i++]) - 32;
            }
        }

        return $words;
    }
}
