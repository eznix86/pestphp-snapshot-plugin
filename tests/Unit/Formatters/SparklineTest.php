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

it('maps a value to one level per scale unit and never goes below the lowest level', function (): void {
    expect(Sparkline::render([0, 10, 20, 70, -5], 10))->toBe('▁▂▃█▁');
});

it('keeps the other levels when the largest value changes under a fixed scale', function (): void {
    expect(Sparkline::render([10, 20, 30], 10))->toBe('▂▃▄')
        ->and(Sparkline::render([10, 20, 60], 10))->toBe('▂▃▇');
});

it('fails when a value is above the largest level of the scale', function (): void {
    expect(fn (): string => Sparkline::render([5, 80], 10))
        ->toThrow(InvalidArgumentException::class, 'The sparkline value [80] is above the largest value this scale allows [70]. Raise the scale.');
});

it('rejects a scale that is not above zero', function (float $scale): void {
    expect(fn (): string => Sparkline::render([1], $scale))->toThrow(InvalidArgumentException::class, 'greater than zero');
})->with([0.0, -1.0]);

it('accepts exactly seven times the scale and rejects anything above it', function (): void {
    expect(Sparkline::render([70], 10))->toBe('█')
        ->and(fn (): string => Sparkline::render([70.01], 10))->toThrow(InvalidArgumentException::class, 'The sparkline value [70.01] is above the largest value this scale allows [70]');
});
