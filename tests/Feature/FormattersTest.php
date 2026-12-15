<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Tests\Support\SnapshotSandbox;
use PHPUnit\Framework\AssertionFailedError;

beforeEach(function (): void {
    $this->sandbox = SnapshotSandbox::create();
});

afterEach(function (): void {
    $this->sandbox->destroy();
});

it('swaps the value for the rendered text so string expectations chain', function (): void {
    expect(['a' => 1, 'b' => 2])->asChart()->toBeString()->toContain('b │ ████████████████████████████████ 2')
        ->and([['n' => 1]])->asTable()->toBe("n\n-\n1")
        ->and([1, 2])->asSparkline()->toBe('▁█')
        ->and(['a' => 1])->asJson()->toBe("{\n    \"a\": 1\n}");
});

it('snapshots the rendered text', function (): void {
    $report = null;

    try {
        expect(['Jan' => 120, 'Feb' => 180])->asChart()->toMatchSnapshot();
    } catch (AssertionFailedError $error) {
        $report = $error->getMessage();
    }

    expect($report)->toContain('new snapshot')->toContain('2 + Feb │ ████████████████████████████████ 180');
});

it('fails with the formatter message on bad input', function (): void {
    expect(fn () => expect([])->asChart())->toThrow(InvalidArgumentException::class, 'non-empty array');
});

it('passes the scale to the formatters as a named argument', function (): void {
    expect(['a' => 30])->asChart(scale: 10)->toBe('a │ ███ 30')
        ->and([10, 20])->asSparkline(scale: 10)->toBe('▂▃');
});

it('plots a list and a callable through the expectation', function (): void {
    expect([0, 1])->asPlot(scale: 1)->toBe(" ●\n●")
        ->and(fn (float $t): float => $t)->asPlot(steps: 2, height: 2)->toBe(" ●\n●");
});
