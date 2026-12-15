<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

use Closure;
use Pest\Plugins\Snapshot as PestSnapshotFlag;
use Pest\Repositories\Snapshot as PestSnapshot;
use Pest\Repositories\SnapshotRepository;
use Pest\Support\Ci;
use Pest\TestSuite;
use PHPUnit\Framework\AssertionFailedError;

final readonly class SnapshotMatcher
{
    private const string CI_VARIABLE = 'CI';

    public function __construct(
        private SnapshotRepository $snapshots,
        private Renderer $renderer,
        private bool $updating,
        private SnapshotChanges $changes,
    ) {}

    public function match(mixed $value, string $message, ?string $as, Closure $next): void
    {
        $text = SnapshotText::fromValue($value);

        if ($this->updating && $text !== null) {
            $this->update($text, $as, $next);

            return;
        }

        try {
            $this->run($next);
        } catch (AssertionFailedError $failure) {
            throw $this->explain($failure, $this->slot($as), $text, $message);
        }
    }

    private function update(string $text, ?string $as, Closure $next): void
    {
        try {
            $this->withoutWriting($next);
        } catch (AssertionFailedError) {
            $this->accept($this->slot($as), $text);

            return;
        }

        TestSuite::getInstance()->registerSnapshotChange("Snapshot unchanged at [{$this->slot($as)->path()}]");
    }

    private function accept(PestSnapshot $snapshot, string $text): void
    {
        $new = SnapshotText::normalize($text);
        $existed = $snapshot->exists();
        $old = $existed ? SnapshotText::fromStored($snapshot->read()) : null;

        $snapshot->write($text);

        $this->changes->record(new SnapshotChange($snapshot->path(), $old, $new));

        TestSuite::getInstance()->registerSnapshotChange(($existed ? 'Snapshot updated' : 'Snapshot created')." at [{$snapshot->path()}]");
    }

    private function slot(?string $as): PestSnapshot
    {
        return $as === null ? $this->snapshots->current() : $this->snapshots->named($as);
    }

    private function withoutWriting(Closure $next): void
    {
        $flag = PestSnapshotFlag::$updateSnapshots;
        PestSnapshotFlag::$updateSnapshots = false;

        try {
            $this->withCiEnvironment($next);
        } finally {
            PestSnapshotFlag::$updateSnapshots = $flag;
        }
    }

    private function run(Closure $next): void
    {
        if ($this->updating) {
            $next();

            return;
        }

        $this->withCiEnvironment($next);
    }

    private function withCiEnvironment(Closure $next): void
    {
        if (Ci::isRunning()) {
            $next();

            return;
        }

        putenv(self::CI_VARIABLE.'=1');

        try {
            $next();
        } finally {
            putenv(self::CI_VARIABLE);
        }
    }

    private function explain(AssertionFailedError $failure, PestSnapshot $snapshot, ?string $text, string $message): AssertionFailedError
    {
        if ($text === null) {
            return $failure;
        }

        $new = SnapshotText::normalize($text);

        if (! $snapshot->exists()) {
            return $this->failure($message, $this->renderer->newSnapshot($snapshot->path(), $new), $failure);
        }

        $old = SnapshotText::fromStored($snapshot->read());

        if ($old === null || $old === $new) {
            return $failure;
        }

        return $this->failure($message, $this->renderer->mismatch($snapshot->path(), $old, $new), $failure);
    }

    private function failure(string $message, string $report, AssertionFailedError $previous): AssertionFailedError
    {
        $prefix = $message === '' ? '' : $message."\n\n";

        return new AssertionFailedError($prefix.$report."\n", 0, $previous);
    }
}
