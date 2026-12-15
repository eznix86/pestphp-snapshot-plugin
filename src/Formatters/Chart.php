<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin\Formatters;

use InvalidArgumentException;

final readonly class Chart
{
    private const int BAR_WIDTH = 32;

    public static function render(mixed $series, ?float $scale = null): string
    {
        if ($scale !== null && $scale <= 0) {
            throw new InvalidArgumentException('The chart scale must be greater than zero.');
        }

        $values = self::validate($series);
        $labelWidth = max(array_map(mb_strlen(...), array_keys($values)));
        $cellsFor = self::cells($values, $scale);
        $valueWidth = max(array_map(static fn (int|float $value): int => strlen((string) $value), $values));

        $rows = [];

        foreach ($values as $label => $value) {
            $bar = str_repeat('█', $cellsFor[$label]);

            $rows[] = $scale === null
                ? sprintf('%s │ %s %s', mb_str_pad((string) $label, $labelWidth), str_pad($bar, self::BAR_WIDTH), str_pad((string) $value, $valueWidth, ' ', STR_PAD_LEFT))
                : sprintf('%s │ %s%s', mb_str_pad((string) $label, $labelWidth), $bar === '' ? '' : $bar.' ', $value);
        }

        return implode("\n", $rows);
    }

    /**
     * @param  non-empty-array<string, int|float>  $values
     * @return non-empty-array<string, int<0, max>>
     */
    private static function cells(array $values, ?float $scale): array
    {
        $max = max($values);

        return array_map(
            static fn (int|float $value): int => max(0, (int) round($scale === null ? ($max > 0 ? $value / $max * self::BAR_WIDTH : 0) : $value / $scale)),
            $values,
        );
    }

    /**
     * @return non-empty-array<string, int|float>
     */
    private static function validate(mixed $series): array
    {
        if (! is_array($series) || $series === []) {
            throw new InvalidArgumentException('A chart needs a non-empty array of label => number.');
        }

        $values = [];

        foreach ($series as $label => $value) {
            if (! is_string($label)) {
                throw new InvalidArgumentException('Chart labels must be strings, ['.get_debug_type($label).'] given.');
            }

            if (! is_int($value) && ! is_float($value)) {
                throw new InvalidArgumentException("The chart value for [{$label}] must be a number, [".get_debug_type($value).'] given.');
            }

            if ($value < 0) {
                throw new InvalidArgumentException("The chart value for [{$label}] must not be negative.");
            }

            $values[$label] = $value;
        }

        return $values;
    }
}
