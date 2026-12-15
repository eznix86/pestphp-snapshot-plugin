<?php

declare(strict_types=1);

final readonly class InvoiceTable
{
    private const int VAT_PERCENT = 20;

    /**
     * @param  list<array{description: string, quantity: int, unitCents: int}>  $lines
     */
    public function __construct(private string $number, private array $lines) {}

    public function render(): string
    {
        $subtotal = array_sum(array_map(static fn (array $line): int => $line['quantity'] * $line['unitCents'], $this->lines));
        $vat = intdiv($subtotal * self::VAT_PERCENT, 100);

        $rows = [['Description', 'Qty', 'Unit', 'Total']];

        foreach ($this->lines as $line) {
            $rows[] = [$line['description'], (string) $line['quantity'], self::money($line['unitCents']), self::money($line['quantity'] * $line['unitCents'])];
        }

        $widths = array_map(static fn (int $column): int => max(array_map(static fn (array $row): int => mb_strlen($row[$column]), $rows)), range(0, 3));
        $out = ['Invoice '.$this->number, ''];

        foreach ($rows as $index => $row) {
            $out[] = self::row($row, $widths);

            if ($index === 0) {
                $out[] = str_repeat('-', array_sum($widths) + 6);
            }
        }

        $out[] = str_repeat('-', array_sum($widths) + 6);

        foreach ([['Subtotal', $subtotal], ['VAT '.self::VAT_PERCENT.'%', $vat], ['Total', $subtotal + $vat]] as [$label, $cents]) {
            $out[] = self::summary($label, self::money($cents), array_sum($widths) + 6);
        }

        return implode("\n", $out);
    }

    /**
     * @param  list<string>  $row
     * @param  list<int>  $widths
     */
    private static function row(array $row, array $widths): string
    {
        return mb_str_pad($row[0], $widths[0]).'  '
            .mb_str_pad($row[1], $widths[1], ' ', STR_PAD_LEFT).'  '
            .mb_str_pad($row[2], $widths[2], ' ', STR_PAD_LEFT).'  '
            .mb_str_pad($row[3], $widths[3], ' ', STR_PAD_LEFT);
    }

    private static function summary(string $label, string $amount, int $width): string
    {
        return $label.str_pad($amount, $width - strlen($label), ' ', STR_PAD_LEFT);
    }

    private static function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', ',');
    }
}

it('renders an invoice with subtotal, VAT and total', function (): void {
    $invoice = new InvoiceTable('2024-0042', [
        ['description' => 'Standing desk', 'quantity' => 2, 'unitCents' => 54900],
        ['description' => 'Cable tray', 'quantity' => 4, 'unitCents' => 1250],
        ['description' => 'Delivery', 'quantity' => 1, 'unitCents' => 4000],
    ]);

    expect($invoice->render())->toMatchSnapshot();
});

it('keeps money right aligned when amounts grow', function (): void {
    $invoice = new InvoiceTable('2024-0043', [
        ['description' => 'Server rack', 'quantity' => 1, 'unitCents' => 1250000],
        ['description' => 'Screws', 'quantity' => 300, 'unitCents' => 5],
    ]);

    $this->assertMatchesSnapshot($invoice->render());
});
