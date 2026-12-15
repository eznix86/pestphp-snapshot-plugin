<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

use Pest\Contracts\Plugins\AddsOutput;
use Pest\Contracts\Plugins\HandlesArguments;
use Pest\Plugins\Concerns\HandleArguments;
use Pest\Plugins\Parallel;
use Pest\Plugins\Snapshot as PestSnapshotFlag;
use Symfony\Component\Console\Output\OutputInterface;

final class Plugin implements AddsOutput, HandlesArguments
{
    use HandleArguments;

    private const string RUN_DIRECTORY = 'SNAPSHOT_CHANGES_DIRECTORY';

    private static SnapshotChanges $changes;

    public function __construct(private readonly OutputInterface $output) {}

    public static function changes(): SnapshotChanges
    {
        self::$changes ??= SnapshotChanges::forRun(Parallel::isWorker(), Parallel::getGlobal('UPDATE_SNAPSHOTS') === true, Parallel::getGlobal(self::RUN_DIRECTORY));

        return self::$changes;
    }

    public function handleArguments(array $arguments): array
    {
        if (! Parallel::isWorker() && Parallel::isEnabled() && $this->hasArgument('--update-snapshots', $arguments)) {
            $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pestphp-snapshot-'.bin2hex(random_bytes(8));
            mkdir($directory);
            Parallel::setGlobal(self::RUN_DIRECTORY, $directory);
        }

        return $arguments;
    }

    public function addOutput(int $exitCode): int
    {
        $this->write(Parallel::isWorker(), PestSnapshotFlag::$updateSnapshots);

        return $exitCode;
    }

    public function write(bool $worker, bool $updating): void
    {
        $summary = $this->summary($worker, $updating, new Renderer($this->output->isDecorated()));

        if ($summary !== '') {
            $this->output->write($summary, true, OutputInterface::OUTPUT_RAW);
        }
    }

    public function summary(bool $worker, bool $updating, Renderer $renderer): string
    {
        if ($worker || ! $updating) {
            return '';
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
