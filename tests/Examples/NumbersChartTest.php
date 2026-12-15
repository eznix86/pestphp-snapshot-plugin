<?php

declare(strict_types=1);

final readonly class SalesChart
{
    private const string LEVELS = '▁▂▃▄▅▆▇█';

    private const int BAR_WIDTH = 32;

    /**
     * @param  array<string, int>  $series
     */
    public function __construct(private array $series) {}

    public function bars(): string
    {
        $labelWidth = max(array_map(mb_strlen(...), array_keys($this->series)));
        $valueWidth = max(array_map(static fn (int $value): int => strlen((string) $value), $this->series));
        $max = max($this->series);

        $rows = [];

        foreach ($this->series as $label => $value) {
            $rows[] = sprintf(
                '%s │ %s %s',
                mb_str_pad($label, $labelWidth),
                str_pad(str_repeat('█', (int) round($value / $max * self::BAR_WIDTH)), self::BAR_WIDTH),
                str_pad((string) $value, $valueWidth, ' ', STR_PAD_LEFT),
            );
        }

        return implode("\n", $rows);
    }

    public function sparkline(): string
    {
        $min = min($this->series);
        $range = max($this->series) - $min;
        $levels = mb_str_split(self::LEVELS);

        return implode('', array_map(
            static fn (int $value): string => $levels[$range === 0 ? 0 : (int) round(($value - $min) / $range * (count($levels) - 1))],
            $this->series,
        ));
    }
}

function firstHalf(): SalesChart
{
    return new SalesChart(['Jan' => 120, 'Feb' => 180, 'Mar' => 150, 'Apr' => 240, 'May' => 300, 'Jun' => 270]);
}

it('draws monthly sales as horizontal bars', function (): void {
    expect(firstHalf()->bars())->toMatchSnapshot();
});

it('draws monthly sales as a sparkline', function (): void {
    $this->assertMatchesSnapshot(firstHalf()->sparkline());
});

it('draws a flat series as the lowest level', function (): void {
    $chart = new SalesChart(['Jan' => 50, 'Feb' => 50, 'Mar' => 50]);

    $this->assertMatchesSnapshot($chart->bars(), 'bars');
    $this->assertMatchesSnapshot($chart->sparkline(), 'sparkline');
});
