<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Formatters\Plot;

it('draws a rising ramp as a diagonal with the highest value on the top row', function (): void {
    $expected = <<<'EOF'
       ●
      ●
     ●
    ●
    EOF;

    expect(Plot::render([0, 1, 2, 3], height: 4))->toBe($expected);
});

it('draws a decreasing series from the top left to the bottom right', function (): void {
    $expected = <<<'EOF'
    ●
     ●
      ●
       ●
    EOF;

    expect(Plot::render([3, 2, 1, 0], height: 4))->toBe($expected);
});

it('samples a callable and draws runs where the curve is flat and single dots where it is steep', function (): void {
    $expected = <<<'EOF'
                 ●●●
               ●●
             ●●
            ●
           ●
         ●●
       ●●
    ●●●
    EOF;

    expect(Plot::render(static fn (float $t): float => $t * $t * (3 - 2 * $t), steps: 16, height: 8))->toBe($expected);
});

it('draws a flat series on a single row', function (): void {
    expect(Plot::render([5, 5, 5], height: 8))->toBe('●●●');
});

it('keeps empty rows so the row count stays stable', function (): void {
    $expected = <<<'EOF'
    ●●●


       ●
    EOF;

    expect(Plot::render([3, 3, 3, 0], scale: 1))->toBe($expected);
});

it('follows the values in scale mode and allows negatives', function (): void {
    $expected = <<<'EOF'
     ●
      ●
    ●
       ●
    EOF;

    expect(Plot::render([0, 2, 1, -1], scale: 1))->toBe($expected);
});

it('adds rows without a cap when a value grows under a scale', function (): void {
    expect(substr_count(Plot::render([0, 3], scale: 1), "\n") + 1)->toBe(4)
        ->and(substr_count(Plot::render([0, 40], scale: 1), "\n") + 1)->toBe(41);
});

it('changes only the old and the new row when one inner sample moves under a fixed scale', function (): void {
    $before = explode("\n", Plot::render([0, 3, 6, 3, 0, 6], scale: 1));
    $after = explode("\n", Plot::render([0, 3, 5, 3, 0, 6], scale: 1));

    $changed = array_keys(array_filter($before, static fn (string $line, int $index): bool => $line !== $after[$index], ARRAY_FILTER_USE_BOTH));

    expect($changed)->toBe([0, 1]);
});

it('rejects bad input', function (mixed $input, array $arguments, string $message): void {
    expect(fn (): string => Plot::render($input, ...$arguments))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'empty list' => [[], [], 'at least one number'],
    'non numeric value' => [[1, 'x'], [], 'must be numbers'],
    'not a list or callable' => ['text', [], 'list of numbers or a callable'],
    'callable without steps' => [fn (float $t): float => $t, [], 'steps of at least 2'],
    'callable with one step' => [fn (float $t): float => $t, ['steps' => 1], 'steps of at least 2'],
    'callable returning text' => [fn (float $t): string => 'x', ['steps' => 3], 'must be numbers'],
    'steps with a list' => [[1, 2], ['steps' => 4], 'only for a callable'],
    'zero scale' => [[1, 2], ['scale' => 0.0], 'greater than zero'],
    'negative scale' => [[1, 2], ['scale' => -1.0], 'greater than zero'],
    'height with a scale' => [[1, 2], ['scale' => 1.0, 'height' => 4], 'cannot be used together'],
    'height of one' => [[1, 2], ['height' => 1], 'at least 2'],
]);
