<?php

namespace App\Helpers;

class ColorHelper
{
    /**
     * Generate a full Tailwind color palette (50-900) from a single base hex color.
     */
    public static function generatePalette($baseHex)
    {
        $baseHex = ltrim($baseHex, '#');
        if (strlen($baseHex) === 3) {
            $baseHex = str_repeat(substr($baseHex, 0, 1), 2) . str_repeat(substr($baseHex, 1, 1), 2) . str_repeat(substr($baseHex, 2, 1), 2);
        }

        $r = hexdec(substr($baseHex, 0, 2));
        $g = hexdec(substr($baseHex, 2, 2));
        $b = hexdec(substr($baseHex, 4, 2));

        return [
            50  => self::mix($r, $g, $b, 255, 255, 255, 0.95),
            100 => self::mix($r, $g, $b, 255, 255, 255, 0.90),
            200 => self::mix($r, $g, $b, 255, 255, 255, 0.75),
            300 => self::mix($r, $g, $b, 255, 255, 255, 0.60),
            400 => self::mix($r, $g, $b, 255, 255, 255, 0.30),
            500 => self::rgbToHex($r, $g, $b), // The exact base color
            600 => self::mix($r, $g, $b, 0, 0, 0, 0.15),
            700 => self::mix($r, $g, $b, 0, 0, 0, 0.30),
            800 => self::mix($r, $g, $b, 0, 0, 0, 0.45),
            900 => self::mix($r, $g, $b, 0, 0, 0, 0.60),
        ];
    }

    private static function mix($r1, $g1, $b1, $r2, $g2, $b2, $weight)
    {
        $w1 = 1 - $weight;
        $w2 = $weight;

        $r = round($r1 * $w1 + $r2 * $w2);
        $g = round($g1 * $w1 + $g2 * $w2);
        $b = round($b1 * $w1 + $b2 * $w2);

        return self::rgbToHex($r, $g, $b);
    }

    private static function rgbToHex($r, $g, $b)
    {
        return sprintf("#%02x%02x%02x", $r, $g, $b);
    }
}
