<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin\Formatters;

use InvalidArgumentException;

final readonly class Plot
{
    private const int DEFAULT_HEIGHT = 32;

    public static function render(mixed $input, ?int $steps = null, ?float $scale = null, ?int $height = null): string
    {
        if ($scale !== null && $scale <= 0) {
            throw new InvalidArgumentException('The plot scale must be greater than zero.');
        }

        if ($scale !== null && $height !== null) {
            throw new InvalidArgumentException('The height option cannot be used together with a scale.');
        }

        if ($height !== null && $height < 2) {
            throw new InvalidArgumentException('The plot height must be at least 2.');
        }

        $values = self::values($input, $steps);
        [$rows, $count] = $scale === null ? self::fitted($values, $height ?? self::DEFAULT_HEIGHT) : self::scaled($values, $scale);

        $lines = [];

        for ($row = 0; $row < $count; $row++) {
            $lines[] = rtrim(implode('', array_map(static fn (int $dotRow): string => $dotRow === $row ? '●' : ' ', $rows)));
        }

        return implode("\n", $lines);
    }

    /**
     * @return non-empty-list<int|float>
     */
    private static function values(mixed $input, ?int $steps): array
    {
        if (is_array($input)) {
            if ($steps !== null) {
                throw new InvalidArgumentException('The steps option is only for a callable, not for a list of numbers.');
            }

            return self::numbers(array_values($input));
        }

        if (! is_callable($input)) {
            throw new InvalidArgumentException('A plot needs a list of numbers or a callable, ['.get_debug_type($input).'] given.');
        }

        if ($steps === null || $steps < 2) {
            throw new InvalidArgumentException('A plot of a callable needs steps of at least 2.');
        }

        return self::numbers(array_map(static fn (int $step): mixed => $input($step / ($steps - 1)), range(0, $steps - 1)));
    }

    /**
     * @param  array<mixed>  $values
     * @return non-empty-list<int|float>
     */
    private static function numbers(array $values): array
    {
        if ($values === []) {
            throw new InvalidArgumentException('A plot needs at least one number.');
        }

        $numbers = [];

        foreach ($values as $value) {
            if (! is_int($value) && ! is_float($value)) {
                throw new InvalidArgumentException('Plot values must be numbers, ['.get_debug_type($value).'] given.');
            }

            $numbers[] = $value;
        }

        return $numbers;
    }

    /**
     * @param  non-empty-list<int|float>  $values
     * @return array{0: non-empty-list<int>, 1: int}
     */
    private static function fitted(array $values, int $height): array
    {
        $min = min($values);
        $max = max($values);

        if ($max - $min <= 0) {
            return [array_fill(0, count($values), 0), 1];
        }

        return [
            array_map(static fn (int|float $value): int => (int) round(($max - $value) / ($max - $min) * ($height - 1)), $values),
            $height,
        ];
    }

    /**
     * @param  non-empty-list<int|float>  $values
     * @return array{0: non-empty-list<int>, 1: int}
     */
    private static function scaled(array $values, float $scale): array
    {
        $levels = array_map(static fn (int|float $value): int => (int) round($value / $scale), $values);
        $top = max($levels);

        return [array_map(static fn (int $level): int => $top - $level, $levels), $top - min($levels) + 1];
    }
}
