<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Formatters\Sparkline;

it('scales from the lowest to the highest value', function (): void {
    expect(Sparkline::render([0, 1, 2, 3, 4, 5, 6, 7]))->toBe('▁▂▃▄▅▆▇█');
});

it('uses the lowest level for a flat series', function (): void {
    expect(Sparkline::render([5, 5, 5]))->toBe('▁▁▁');
});

it('accepts a single value and floats', function (): void {
    expect(Sparkline::render([2.5]))->toBe('▁')
        ->and(Sparkline::render([0.0, 1.0]))->toBe('▁█');
});

it('rejects bad input', function (mixed $input, string $message): void {
    expect(fn (): string => Sparkline::render($input))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'empty list' => [[], 'non-empty list'],
    'not an array' => [5, 'non-empty list'],
    'non numeric' => [[1, 'x'], 'must be numbers'],
]);
