<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

use Closure;
use Pest\Repositories\Snapshot as PestSnapshot;
use Pest\Repositories\SnapshotRepository;
use Pest\Support\Ci;
use PHPUnit\Framework\AssertionFailedError;

final readonly class SnapshotMatcher
{
    private const string CI_VARIABLE = 'CI';

    public function __construct(
        private SnapshotRepository $snapshots,
        private Renderer $renderer,
        private bool $updating,
    ) {}

    public function match(mixed $value, string $message, ?string $as, Closure $next): void
    {
        try {
            $this->run($next);
        } catch (AssertionFailedError $failure) {
            $snapshot = $as === null ? $this->snapshots->current() : $this->snapshots->named($as);

            throw $this->explain($failure, $snapshot, SnapshotText::fromValue($value), $message);
        }
    }

    private function run(Closure $next): void
    {
        if ($this->updating || Ci::isRunning()) {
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

    private function explain(AssertionFailedError $failure, PestSnapshot $snapshot, ?string $new, string $message): AssertionFailedError
    {
        if ($new === null) {
            return $failure;
        }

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
