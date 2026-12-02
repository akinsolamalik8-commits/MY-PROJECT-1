<?php
declare(strict_types=1);

/**
 * Verhoeff check digit (dihedral-group algorithm).
 * Catches every single-digit typing error and every swap of two neighbouring digits.
 * Used for record numbers that carry a check digit.
 */
final class Verhoeff
{
    private const D = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9], [1, 2, 3, 4, 0, 6, 7, 8, 9, 5], [2, 3, 4, 0, 1, 7, 8, 9, 5, 6],
        [3, 4, 0, 1, 2, 8, 9, 5, 6, 7], [4, 0, 1, 2, 3, 9, 5, 6, 7, 8], [5, 9, 8, 7, 6, 0, 4, 3, 2, 1],
        [6, 5, 9, 8, 7, 1, 0, 4, 3, 2], [7, 6, 5, 9, 8, 2, 1, 0, 4, 3], [8, 7, 6, 5, 9, 3, 2, 1, 0, 4],
        [9, 8, 7, 6, 5, 4, 3, 2, 1, 0],
    ];
    private const P = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9], [1, 5, 7, 6, 2, 8, 3, 0, 9, 4], [5, 8, 0, 3, 7, 9, 6, 1, 4, 2],
        [8, 9, 1, 6, 0, 4, 3, 5, 2, 7], [9, 4, 5, 3, 1, 2, 6, 8, 7, 0], [4, 2, 8, 6, 5, 7, 3, 9, 0, 1],
        [2, 7, 9, 3, 8, 0, 6, 4, 1, 5], [7, 0, 4, 6, 9, 1, 3, 2, 5, 8],
    ];
    private const INV = [0, 4, 3, 2, 1, 5, 6, 7, 8, 9];

    public static function checkDigit(string $digits): int
    {
        $c = 0;
        $rev = strrev($digits);
        for ($i = 0, $n = strlen($rev); $i < $n; $i++) {
            $c = self::D[$c][self::P[($i + 1) % 8][(int) $rev[$i]]];
        }
        return self::INV[$c];
    }

    /** $digits INCLUDES the trailing check digit. */
    public static function isValid(string $digits): bool
    {
        if (!preg_match('/^\d{2,}$/', $digits)) {
            return false;
        }
        $c = 0;
        $rev = strrev($digits);
        for ($i = 0, $n = strlen($rev); $i < $n; $i++) {
            $c = self::D[$c][self::P[$i % 8][(int) $rev[$i]]];
        }
        return $c === 0;
    }

    /** Step-by-step working, used by the on-screen Lab so students can see the algorithm. */
    public static function trace(string $digits): array
    {
        $c = 0;
        $steps = [];
        $rev = strrev($digits);
        for ($i = 0, $n = strlen($rev); $i < $n; $i++) {
            $d = (int) $rev[$i];
            $p = self::P[($i + 1) % 8][$d];
            $new = self::D[$c][$p];
            $steps[] = ['label' => 'Digit ' . ($i + 1) . ' (from the right): ' . $d, 'working' => "permute(pos " . (($i + 1) % 8) . ", {$d}) = {$p};  d({$c}, {$p}) = {$new}", 'result' => (string) $new];
            $c = $new;
        }
        $steps[] = ['label' => 'Check digit', 'working' => "inverse({$c}) = " . self::INV[$c], 'result' => (string) self::INV[$c]];
        return $steps;
    }
}
