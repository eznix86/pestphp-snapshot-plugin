<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin\Formatters;

use InvalidArgumentException;

final readonly class Sparkline
{
    private const string LEVELS = '▁▂▃▄▅▆▇█';

    public static function render(mixed $numbers, ?float $scale = null): string
    {
        if ($scale !== null && $scale <= 0) {
            throw new InvalidArgumentException('The sparkline scale must be greater than zero.');
        }

        $values = self::validate($numbers);
        $levels = mb_str_split(self::LEVELS);
        $top = count($levels) - 1;

        $indexes = $scale === null ? self::fitted($values, $top) : self::scaled($values, $scale, $top);

        return implode('', array_map(static fn (int $index): string => $levels[$index], $indexes));
    }

    /**
     * @param  non-empty-list<int|float>  $values
     * @return list<int>
     */
    private static function fitted(array $values, int $top): array
    {
        $min = min($values);
        $range = max($values) - $min;

        return array_map(static fn (int|float $value): int => $range <= 0 ? 0 : (int) round(($value - $min) / $range * $top), $values);
    }

    /**
     * @param  non-empty-list<int|float>  $values
     * @return list<int>
     */
    private static function scaled(array $values, float $scale, int $top): array
    {
        return array_map(static function (int|float $value) use ($scale, $top): int {
            if ($value > $top * $scale) {
                throw new InvalidArgumentException(sprintf(
                    'The sparkline value [%s] is above the largest value this scale allows [%s]. Raise the scale.',
                    $value,
                    $top * $scale,
                ));
            }

            return max(0, (int) round($value / $scale));
        }, $values);
    }

    /**
     * @return non-empty-list<int|float>
     */
    private static function validate(mixed $numbers): array
    {
        if (! is_array($numbers) || $numbers === []) {
            throw new InvalidArgumentException('A sparkline needs a non-empty list of numbers.');
        }

        $values = [];

        foreach ($numbers as $number) {
            if (! is_int($number) && ! is_float($number)) {
                throw new InvalidArgumentException('Sparkline values must be numbers, ['.get_debug_type($number).'] given.');
            }

            $values[] = $number;
        }

        return $values;
    }
}
