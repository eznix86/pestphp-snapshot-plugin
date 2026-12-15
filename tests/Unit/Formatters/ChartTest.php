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
