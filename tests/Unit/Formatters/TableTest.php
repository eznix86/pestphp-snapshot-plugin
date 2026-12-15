<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Formatters\Table;

it('aligns numbers right and text left under a dashed header', function (): void {
    $expected = <<<'EOF'
    name   qty  price
    -----------------
    Desk     2  549.5
    Cable   10     12
    EOF;

    $rows = [
        ['name' => 'Desk', 'qty' => 2, 'price' => 549.5],
        ['name' => 'Cable', 'qty' => 10, 'price' => 12],
    ];

    expect(Table::render($rows))->toBe($expected);
});

it('right aligns columns of formatted numbers', function (): void {
    $expected = <<<'EOF'
    item     price  share
    ---------------------
    Desk    549.00    20%
    Rack  1,098.00     5%
    EOF;

    $rows = [
        ['item' => 'Desk', 'price' => '549.00', 'share' => '20%'],
        ['item' => 'Rack', 'price' => '1,098.00', 'share' => '5%'],
    ];

    expect(Table::render($rows))->toBe($expected);
});

it('keeps a column left aligned when one cell is not a number', function (): void {
    $expected = <<<'EOF'
    id  qty
    -------
    a   12
    b   n/a
    EOF;

    expect(Table::render([['id' => 'a', 'qty' => '12'], ['id' => 'b', 'qty' => 'n/a']]))->toBe($expected);
});

it('shows null as empty and booleans as words', function (): void {
    $expected = <<<'EOF'
    a  b
    -------
    x  true
    y
    EOF;

    expect(Table::render([['a' => 'x', 'b' => true], ['a' => 'y', 'b' => null]]))->toBe($expected);
});

it('rejects bad input', function (mixed $input, string $message): void {
    expect(fn (): string => Table::render($input))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'empty list' => [[], 'non-empty list'],
    'not a list' => [['a' => ['x' => 1]], 'non-empty list'],
    'row is not an array' => [['text'], 'must be a non-empty array'],
    'different keys' => [[['a' => 1], ['b' => 2]], 'different columns'],
    'non scalar cell' => [[['a' => [1]]], 'must be a scalar'],
]);
