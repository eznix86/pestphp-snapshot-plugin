<?php

declare(strict_types=1);

it('renders invoice lines as a table', function (): void {
    $lines = [
        ['item' => 'Standing desk', 'qty' => 2, 'unit' => number_format(549, 2), 'total' => number_format(1098, 2)],
        ['item' => 'Cable tray', 'qty' => 4, 'unit' => number_format(12.5, 2), 'total' => number_format(50, 2)],
        ['item' => 'Delivery', 'qty' => 1, 'unit' => number_format(40, 2), 'total' => number_format(40, 2)],
    ];

    expect($lines)->asTable()->toMatchSnapshot();
});

it('shows missing values as empty cells', function (): void {
    $stock = [
        ['sku' => 'A-1', 'count' => 12, 'note' => null],
        ['sku' => 'B-22', 'count' => 3, 'note' => 'reorder'],
    ];

    $this->assertMatchesSnapshot(expect($stock)->asTable()->value);
});
