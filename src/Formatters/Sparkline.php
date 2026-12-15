<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin\Formatters;

use InvalidArgumentException;

final readonly class Sparkline
{
    private const string LEVELS = '▁▂▃▄▅▆▇█';

    public static function render(mixed $numbers): string
    {
        $values = self::validate($numbers);
        $min = min($values);
        $range = max($values) - $min;
        $levels = mb_str_split(self::LEVELS);
        $top = count($levels) - 1;

        return implode('', array_map(
            static fn (int|float $value): string => $levels[$range <= 0 ? 0 : (int) round(($value - $min) / $range * $top)],
            $values,
        ));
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
