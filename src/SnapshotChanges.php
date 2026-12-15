<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

final class SnapshotChanges
{
    /**
     * @var list<SnapshotChange>
     */
    private array $changes = [];

    public function record(SnapshotChange $change): void
    {
        $this->changes[] = $change;
    }

    /**
     * @return list<SnapshotChange>
     */
    public function flush(): array
    {
        $changes = $this->changes;
        $this->changes = [];

        return $changes;
    }
}
