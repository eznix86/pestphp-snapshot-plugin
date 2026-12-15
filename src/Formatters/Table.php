<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin\Formatters;

use InvalidArgumentException;

final readonly class Table
{
    private const string GAP = '  ';

    private const string NUMBER_PATTERN = '/^-?(\d+|\d{1,3}(,\d{3})+)(\.\d+)?%?$/';

    public static function render(mixed $rows): string
    {
        $list = self::validate($rows);
        $columns = array_keys($list[0]);
        $lines = [$columns];

        foreach ($list as $row) {
            $lines[] = array_map(self::text(...), array_values($row));
        }

        $widths = array_map(
            static fn (int $column): int => max(array_map(static fn (array $line): int => mb_strlen($line[$column]), $lines)),
            array_keys($columns),
        );
        $numeric = array_map(static fn (string $name): bool => self::isNumeric(array_column($list, $name)), $columns);

        $out = [self::line($lines[0], $widths, $numeric), str_repeat('-', array_sum($widths) + mb_strlen(self::GAP) * (count($columns) - 1))];

        foreach (array_slice($lines, 1) as $line) {
            $out[] = self::line($line, $widths, $numeric);
        }

        return implode("\n", $out);
    }

    /**
     * @return non-empty-list<non-empty-array<string, scalar|null>>
     */
    private static function validate(mixed $rows): array
    {
        if (! is_array($rows) || $rows === [] || ! array_is_list($rows)) {
            throw new InvalidArgumentException('A table needs a non-empty list of rows.');
        }

        $list = [];
        $columns = null;

        foreach ($rows as $index => $row) {
            if (! is_array($row) || $row === []) {
                throw new InvalidArgumentException("Table row [{$index}] must be a non-empty array of column => value.");
            }

            $columns ??= array_keys($row);

            if (array_keys($row) !== $columns) {
                throw new InvalidArgumentException("Table row [{$index}] has different columns than the first row.");
            }

            foreach ($row as $name => $cell) {
                if (! is_string($name) || ($cell !== null && ! is_scalar($cell))) {
                    throw new InvalidArgumentException("Table cell [{$index}][{$name}] must be a scalar or null with a string column name.");
                }
            }

            $list[] = $row;
        }

        return $list;
    }

    /**
     * @param  list<scalar|null>  $cells
     */
    private static function isNumeric(array $cells): bool
    {
        $filled = array_filter($cells, static fn (mixed $cell): bool => $cell !== null);

        return $filled !== [] && array_all($filled, static fn (mixed $cell): bool => is_int($cell) || is_float($cell) || (is_string($cell) && preg_match(self::NUMBER_PATTERN, $cell) === 1));
    }

    private static function text(int|float|string|bool|null $cell): string
    {
        return match (true) {
            $cell === null => '',
            is_bool($cell) => $cell ? 'true' : 'false',
            default => (string) $cell,
        };
    }

    /**
     * @param  list<string>  $cells
     * @param  list<int>  $widths
     * @param  list<bool>  $numeric
     */
    private static function line(array $cells, array $widths, array $numeric): string
    {
        $padded = [];

        foreach ($cells as $i => $cell) {
            $padded[] = mb_str_pad($cell, $widths[$i], ' ', $numeric[$i] ? STR_PAD_LEFT : STR_PAD_RIGHT);
        }

        return rtrim(implode(self::GAP, $padded));
    }
}
