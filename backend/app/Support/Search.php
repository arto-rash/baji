<?php

namespace App\Support;

class Search
{
    /** Common question words: they say nothing about the topic, so they must not rank articles. */
    private const STOP_WORDS = [
        'about', 'does', 'from', 'girl', 'have', 'help', 'keep', 'keeps', 'many', 'much', 'normal', 'should', 'some', 'that', 'them', 'they', 'this',
        'what', 'when', 'where', 'which', 'will', 'with', 'would', 'your',
        'если', 'как', 'когда', 'меня', 'мне', 'нормально', 'почему', 'что', 'это',
        'amma', 'mene', 'menim', 'nece', 'nedir', 'niye', 'normaldir', 'ucun',
    ];

    /**
     * Words worth matching. Azerbaijani and Russian add endings to the stem, so only the
     * start of a long word is kept: "aybaşım" and "ağrılıdır" still find "aybaşı" and "ağrı".
     */
    public static function keywords(string $query): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', self::normalize($query), flags: PREG_SPLIT_NO_EMPTY);
        $minimum = count($words) > 1 ? 4 : 3;

        return array_values(array_unique(array_map(
            fn (string $w) => mb_substr($w, 0, 5),
            array_filter($words, fn (string $w) => mb_strlen($w) >= $minimum && ! in_array($w, self::STOP_WORDS, true)),
        )));
    }

    /** Lower-cases and folds Azerbaijani letters, so "aybasi" finds "aybaşı". */
    public static function normalize(string $text): string
    {
        return strtr(mb_strtolower($text), [
            'ə' => 'e', 'ı' => 'i', 'ş' => 's', 'ç' => 'c', 'ğ' => 'g', 'ö' => 'o', 'ü' => 'u', 'ё' => 'е',
        ]);
    }
}
