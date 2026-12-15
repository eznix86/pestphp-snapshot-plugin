<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin\Tests\Support;

use Eznix86\PestphpSnapshotPlugin\Plugin;
use Pest\Plugins\Snapshot as PestSnapshotFlag;
use Pest\Repositories\SnapshotRepository;
use Pest\TestSuite;
use PHPUnit\Framework\TestCase;

final readonly class SnapshotSandbox
{
    private function __construct(
        public string $directory,
        private SnapshotRepository $original,
        private bool $originalFlag,
        private string|false $originalNoColor,
    ) {}

    public static function create(): self
    {
        $suite = TestSuite::getInstance();
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pestphp-snapshot-'.bin2hex(random_bytes(6));
        mkdir($directory);

        $sandbox = new self($directory, $suite->snapshots, PestSnapshotFlag::$updateSnapshots, getenv('NO_COLOR'));
        putenv('NO_COLOR=1');
        $suite->snapshots = new SnapshotRepository($suite->rootPath, $directory, '.pest/snapshots');
        PestSnapshotFlag::$updateSnapshots = false;

        return $sandbox;
    }

    public function updating(bool $updating = true): void
    {
        PestSnapshotFlag::$updateSnapshots = $updating;
        TestSuite::getInstance()->snapshots->forget();
        $this->forgetRecordedChanges();
    }

    /**
     * @return list<string>
     */
    public function recordedChanges(): array
    {
        $test = TestSuite::getInstance()->test;

        return $test instanceof TestCase ? \Closure::bind(fn (): array => $this->__snapshotChanges, $test, $test::class)() : [];
    }

    private function forgetRecordedChanges(): void
    {
        $test = TestSuite::getInstance()->test;

        if ($test instanceof TestCase) {
            \Closure::bind(fn (): array => $this->__snapshotChanges = [], $test, $test::class)();
        }
    }

    /**
     * @return list<string>
     */
    public function files(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            $files[] = $file->getFilename();
        }

        sort($files);

        return $files;
    }

    public function destroy(): void
    {
        Plugin::changes()->flush();
        TestSuite::getInstance()->snapshots = $this->original;
        PestSnapshotFlag::$updateSnapshots = $this->originalFlag;
        putenv($this->originalNoColor === false ? 'NO_COLOR' : 'NO_COLOR='.$this->originalNoColor);
        $this->remove($this->directory);
    }

    private function remove(string $path): void
    {
        if (is_file($path)) {
            unlink($path);

            return;
        }

        foreach (array_diff(scandir($path) ?: [], ['.', '..']) as $entry) {
            $this->remove($path.DIRECTORY_SEPARATOR.$entry);
        }

        rmdir($path);
    }
}
