<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

final readonly class SnapshotChange
{
    public function __construct(
        public string $path,
        public ?string $old,
        public string $new,
    ) {}
}
