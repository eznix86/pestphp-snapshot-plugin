<?php

declare(strict_types=1);

it('plots an ease in out curve one column per sample', function (): void {
    expect(fn (float $t): float => $t * $t * (3 - 2 * $t))->asPlot(steps: 37, height: 32)->toMatchSnapshot();
});
