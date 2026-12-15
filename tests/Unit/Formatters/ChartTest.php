<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Formatters\Chart;

it('scales bars to the longest one and pads labels', function (): void {
    $expected = <<<'EOF'
    Jan   │ ████████████████  50
    Feb   │ ████████████████████████████████ 100
    March │                                    0
    EOF;

    expect(Chart::render(['Jan' => 50, 'Feb' => 100, 'March' => 0]))->toBe($expected);
});

it('draws no bars for an all zero series', function (): void {
    $expected = <<<'EOF'
    a │                                  0
    b │                                  0
    EOF;

    expect(Chart::render(['a' => 0, 'b' => 0]))->toBe($expected);
});

it('accepts floats', function (): void {
    $expected = <<<'EOF'
    a │ ████████████████ 1.5
    b │ ████████████████████████████████   3
    EOF;

    expect(Chart::render(['a' => 1.5, 'b' => 3.0]))->toBe($expected);
});

it('rejects bad input', function (mixed $input, string $message): void {
    expect(fn (): string => Chart::render($input))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'empty array' => [[], 'non-empty array'],
    'not an array' => ['text', 'non-empty array'],
    'non numeric value' => [['a' => 'x'], 'must be a number'],
    'negative value' => [['a' => -1], 'must not be negative'],
    'non string key' => [[1, 2], 'labels must be strings'],
]);

it('draws one cell per scale unit and pads nothing', function (): void {
    $expected = <<<'EOF'
    Jan   │ ██ 20
    Feb   │ █████ 50
    March │ 0
    EOF;

    expect(Chart::render(['Jan' => 20, 'Feb' => 50, 'March' => 0], 10))->toBe($expected);
});

it('lets bars grow beyond 32 cells with a scale', function (): void {
    $bar = str_repeat('█', 40);
    $expected = <<<EOF
    a │ {$bar} 400
    EOF;

    expect(Chart::render(['a' => 400], 10))->toBe($expected);
});

it('moves only its own bar when the largest value changes under a fixed scale', function (): void {
    $before = explode("\n", Chart::render(['Jan' => 20, 'Feb' => 50, 'Mar' => 100], 10));
    $after = explode("\n", Chart::render(['Jan' => 20, 'Feb' => 50, 'Mar' => 1000], 10));

    expect(array_slice($after, 0, 2))->toBe(array_slice($before, 0, 2))
        ->and($after[2])->not->toBe($before[2])
        ->and(mb_substr_count($after[2], '█'))->toBe(100);
});

it('rejects a scale that is not above zero', function (float $scale): void {
    expect(fn (): string => Chart::render(['a' => 1], $scale))->toThrow(InvalidArgumentException::class, 'greater than zero');
})->with([0.0, -1.0]);
