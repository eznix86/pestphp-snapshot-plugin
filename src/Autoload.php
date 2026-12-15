<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

use Closure;
use Pest\Plugin;
use Pest\Plugins\Snapshot as PestSnapshotFlag;
use Pest\TestSuite;

Plugin::uses(InteractsWithSnapshot::class);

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
        )->match($this->value, $message, $as, $next); // @phpstan-ignore variable.undefined, property.nonObject
    });
}
