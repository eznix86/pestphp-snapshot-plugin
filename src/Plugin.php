<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

use Pest\Contracts\Plugins\AddsOutput;
use Pest\Plugins\Parallel;
use Pest\Plugins\Snapshot as PestSnapshotFlag;
use Symfony\Component\Console\Output\OutputInterface;

final class Plugin implements AddsOutput
{
    private const string PARALLEL_NOTE = 'Run without --parallel to see the snapshot diffs.';

    private static SnapshotChanges $changes;

    public function __construct(private readonly OutputInterface $output) {}

    public static function changes(): SnapshotChanges
    {
        return self::$changes ??= new SnapshotChanges;
    }

    public function addOutput(int $exitCode): int
    {
        $this->write(Parallel::isEnabled(), Parallel::isWorker(), PestSnapshotFlag::$updateSnapshots);

        return $exitCode;
    }

    public function write(bool $parallel, bool $worker, bool $updating): void
    {
        $summary = $this->summary($parallel, $worker, $updating, new Renderer($this->output->isDecorated()));

        if ($summary !== '') {
            $this->output->write($summary, true, OutputInterface::OUTPUT_RAW);
        }
    }

    public function summary(bool $parallel, bool $worker, bool $updating, Renderer $renderer): string
    {
        if ($worker || ! $updating) {
            return '';
        }

        if ($parallel) {
            return "\n  ".self::PARALLEL_NOTE."\n";
        }

        $changes = self::changes()->flush();

        if ($changes === []) {
            return '';
        }

        $boxes = array_map(static fn (SnapshotChange $change): string => $change->old === null
            ? $renderer->newSnapshot($change->path, $change->new, false)
            : $renderer->mismatch($change->path, $change->old, $change->new, false), $changes);

        return "\n  Updated snapshots\n\n".implode("\n\n", $boxes)."\n";
    }
}
