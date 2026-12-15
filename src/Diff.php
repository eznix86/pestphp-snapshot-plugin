<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

final readonly class Diff
{
    /**
     * @return list<DiffLine>
     */
    public static function lines(string $old, string $new): array
    {
        $a = explode("\n", $old);
        $b = explode("\n", $new);
        $prefix = self::commonPrefix($a, $b);
        $suffix = self::commonSuffix($a, $b, $prefix);

        $middleA = array_slice($a, $prefix, count($a) - $prefix - $suffix);
        $middleB = array_slice($b, $prefix, count($b) - $prefix - $suffix);

        $lines = [];

        foreach (array_slice($b, 0, $prefix) as $i => $text) {
            $lines[] = new DiffLine(LineKind::Shared, $i + 1, $text);
        }

        foreach (self::middle($middleA, $middleB, $prefix) as $line) {
            $lines[] = $line;
        }

        $start = count($b) - $suffix;

        foreach (array_slice($b, $start) as $i => $text) {
            $lines[] = new DiffLine(LineKind::Shared, $start + $i + 1, $text);
        }

        return $lines;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private static function commonPrefix(array $a, array $b): int
    {
        $prefix = 0;
        $max = min(count($a), count($b));

        while ($prefix < $max && $a[$prefix] === $b[$prefix]) {
            $prefix++;
        }

        return $prefix;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private static function commonSuffix(array $a, array $b, int $prefix): int
    {
        $suffix = 0;
        $max = min(count($a), count($b)) - $prefix;

        while ($suffix < $max && $a[count($a) - 1 - $suffix] === $b[count($b) - 1 - $suffix]) {
            $suffix++;
        }

        return $suffix;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     * @return list<DiffLine>
     */
    private static function middle(array $a, array $b, int $offset): array
    {
        $lengths = self::lcsLengths($a, $b);
        $lines = [];
        $i = 0;
        $j = 0;

        while ($i < count($a) && $j < count($b)) {
            if ($a[$i] === $b[$j]) {
                $lines[] = new DiffLine(LineKind::Shared, $offset + $j + 1, $b[$j]);
                $i++;
                $j++;
            } elseif ($lengths[$i + 1][$j] >= $lengths[$i][$j + 1]) {
                $lines[] = new DiffLine(LineKind::Old, $offset + $i + 1, $a[$i]);
                $i++;
            } else {
                $lines[] = new DiffLine(LineKind::New, $offset + $j + 1, $b[$j]);
                $j++;
            }
        }

        for (; $i < count($a); $i++) {
            $lines[] = new DiffLine(LineKind::Old, $offset + $i + 1, $a[$i]);
        }

        for (; $j < count($b); $j++) {
            $lines[] = new DiffLine(LineKind::New, $offset + $j + 1, $b[$j]);
        }

        return $lines;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     * @return array<int, array<int, int>>
     */
    private static function lcsLengths(array $a, array $b): array
    {
        $n = count($a);
        $m = count($b);
        $lengths = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lengths[$i][$j] = $a[$i] === $b[$j]
                    ? $lengths[$i + 1][$j + 1] + 1
                    : max($lengths[$i + 1][$j], $lengths[$i][$j + 1]);
            }
        }

        return $lengths;
    }
}
