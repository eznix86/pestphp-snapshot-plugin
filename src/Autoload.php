<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

use Closure;
use Eznix86\PestphpSnapshotPlugin\Formatters\Chart;
use Eznix86\PestphpSnapshotPlugin\Formatters\Json;
use Eznix86\PestphpSnapshotPlugin\Formatters\Plot;
use Eznix86\PestphpSnapshotPlugin\Formatters\Sparkline;
use Eznix86\PestphpSnapshotPlugin\Formatters\Table;
use Pest\Expectation;
use Pest\Plugin as PestPlugin;
use Pest\Plugins\Snapshot as PestSnapshotFlag;
use Pest\TestSuite;

PestPlugin::uses(InteractsWithSnapshot::class);

function assertMatchesSnapshot(mixed $value, ?string $title = null): void
{
    test()->assertMatchesSnapshot($value, $title); // @phpstan-ignore method.notFound
}

if (function_exists('expect')) {
    expect()->pipe('toMatchSnapshot', function (Closure $next, string $message = '', ?string $as = null): void {
        new SnapshotMatcher(
            TestSuite::getInstance()->snapshots,
            Renderer::detect(),
            PestSnapshotFlag::$updateSnapshots,
            Plugin::changes(),
        )->match($this->value, $message, $as, $next); // @phpstan-ignore variable.undefined, property.nonObject
    });

    expect()->extend('asChart', function (?float $scale = null): Expectation {
        /** @var Expectation<mixed> $this */
        $this->value = Chart::render($this->value, $scale);

        return $this;
    });

    expect()->extend('asTable', function (): Expectation {
        /** @var Expectation<mixed> $this */
        $this->value = Table::render($this->value);

        return $this;
    });

    expect()->extend('asSparkline', function (?float $scale = null): Expectation {
        /** @var Expectation<mixed> $this */
        $this->value = Sparkline::render($this->value, $scale);

        return $this;
    });

    expect()->extend('asPlot', function (?int $steps = null, ?float $scale = null, ?int $height = null): Expectation {
        /** @var Expectation<mixed> $this */
        $this->value = Plot::render($this->value, $steps, $scale, $height);

        return $this;
    });

    expect()->extend('asJson', function (): Expectation {
        /** @var Expectation<mixed> $this */
        $this->value = Json::render($this->value);

        return $this;
    });
}
