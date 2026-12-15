<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

trait InteractsWithSnapshot
{
    public function assertMatchesSnapshot(mixed $value, ?string $title = null): void
    {
        expect($value)->toMatchSnapshot(as: $title);
    }
}
