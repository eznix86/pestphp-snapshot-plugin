<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

final readonly class DiffLine
{
    public function __construct(
        public LineKind $kind,
        public int $number,
        public string $text,
    ) {}
}
