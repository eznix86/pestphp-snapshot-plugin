<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

use RuntimeException;

final class SnapshotChanges
{
    /**
     * @var list<SnapshotChange>
     */
    private array $changes = [];

    public function __construct(private readonly ?string $directory = null) {}

    public static function forRun(bool $worker, bool $updating, string|int|bool|null $directory): self
    {
        if (is_string($directory)) {
            return new self($directory);
        }

        if ($worker && $updating) {
            throw new RuntimeException("The parallel snapshot summary could not start: the arguments handler of eznix86/pestphp-snapshot-plugin did not run before Pest's Parallel plugin. Please report this.");
        }

        return new self;
    }

    public function record(SnapshotChange $change): void
    {
        if ($this->directory === null) {
            $this->changes[] = $change;

            return;
        }

        $file = $this->directory.DIRECTORY_SEPARATOR.bin2hex(random_bytes(8)).'.json';

        if (! is_dir($this->directory) || file_put_contents($file, json_encode([$change->path, $change->old, $change->new], JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new RuntimeException("Could not record the snapshot change in [{$this->directory}].");
        }
    }

    /**
     * @return list<SnapshotChange>
     */
    public function flush(): array
    {
        $changes = [...$this->changes, ...$this->readDirectory()];
        $this->changes = [];

        usort($changes, static fn (SnapshotChange $a, SnapshotChange $b): int => $a->path <=> $b->path);

        return $changes;
    }

    /**
     * @return list<SnapshotChange>
     */
    private function readDirectory(): array
    {
        if ($this->directory === null || ! is_dir($this->directory)) {
            return [];
        }

        $changes = [];

        foreach (glob($this->directory.DIRECTORY_SEPARATOR.'*.json') ?: [] as $file) {
            /** @var array{0: string, 1: string|null, 2: string} $data */
            $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            $changes[] = new SnapshotChange($data[0], $data[1], $data[2]);
            unlink($file);
        }

        rmdir($this->directory);

        return $changes;
    }
}
