<?php

declare(strict_types=1);

it('draws monthly sales as horizontal bars', function (): void {
    $sales = ['Jan' => 120, 'Feb' => 180, 'Mar' => 150, 'Apr' => 240, 'May' => 300, 'Jun' => 270];

    expect($sales)->asChart()->toMatchSnapshot();
});

it('draws monthly sales as a sparkline', function (): void {
    $this->assertMatchesSnapshot(expect([120, 180, 150, 240, 300, 270])->asSparkline()->value);
});

it('snapshots a flat series with a bar chart and a titled sparkline', function (): void {
    expect(['Jan' => 50, 'Feb' => 50, 'Mar' => 50])->asChart()->toMatchSnapshot()
        ->and([50, 50, 50])->asSparkline()
        ->toMatchSnapshot(as: 'sparkline');
});

it('keeps bars comparable between runs with a fixed scale', function (): void {
    $visits = ['Mon' => 1200, 'Tue' => 1850, 'Wed' => 960, 'Thu' => 2400];

    expect($visits)->asChart(scale: 100)->toMatchSnapshot();
});
