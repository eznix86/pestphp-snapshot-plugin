<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\SnapshotChange;
use Eznix86\PestphpSnapshotPlugin\SnapshotChanges;

beforeEach(function (): void {
    $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'pestphp-snapshot-test-'.bin2hex(random_bytes(6));
    mkdir($this->directory);
});

afterEach(function (): void {
    if (is_dir($this->directory)) {
        array_map(unlink(...), glob($this->directory.'/*') ?: []);
        rmdir($this->directory);
    }
});

it('keeps changes in memory without a directory and sorts them by path', function (): void {
    $changes = new SnapshotChanges;
    $changes->record(new SnapshotChange('b.snap', null, 'b'));
    $changes->record(new SnapshotChange('a.snap', 'old', 'a'));

    expect(array_map(static fn (SnapshotChange $change): string => $change->path, $changes->flush()))->toBe(['a.snap', 'b.snap'])
        ->and($changes->flush())->toBeEmpty();
});

it('collects changes written by several recorders through the directory in a stable order', function (): void {
    $worker = new SnapshotChanges($this->directory);
    $otherWorker = new SnapshotChanges($this->directory);
    $worker->record(new SnapshotChange('c.snap', 'old c', "new\nc"));
    $otherWorker->record(new SnapshotChange('a.snap', null, 'new a'));
    $worker->record(new SnapshotChange('b.snap', 'old b', 'new b'));

    $collected = new SnapshotChanges($this->directory)->flush();

    expect($collected)->toEqual([
        new SnapshotChange('a.snap', null, 'new a'),
        new SnapshotChange('b.snap', 'old b', 'new b'),
        new SnapshotChange('c.snap', 'old c', "new\nc"),
    ]);
});

it('removes the directory once the changes are flushed', function (): void {
    $changes = new SnapshotChanges($this->directory);
    $changes->record(new SnapshotChange('a.snap', null, 'a'));

    $changes->flush();

    expect(is_dir($this->directory))->toBeFalse();
});

it('fails when the run directory is missing', function (): void {
    $changes = new SnapshotChanges($this->directory.'-missing');

    expect(fn () => $changes->record(new SnapshotChange('a.snap', null, 'a')))->toThrow(RuntimeException::class);
});

it('fails in a worker that is updating when the run directory is missing', function (): void {
    expect(fn (): SnapshotChanges => SnapshotChanges::forRun(worker: true, updating: true, directory: null))
        ->toThrow(RuntimeException::class, 'did not run before Pest');
});

it('uses memory outside an updating worker and the directory when given', function (bool $worker, bool $updating): void {
    $changes = SnapshotChanges::forRun($worker, $updating, null);
    $changes->record(new SnapshotChange('a.snap', null, 'a'));

    expect($changes->flush())->toHaveCount(1);
})->with([[false, false], [false, true], [true, false]]);

it('writes to the run directory when it is given', function (): void {
    SnapshotChanges::forRun(true, true, $this->directory)->record(new SnapshotChange('a.snap', null, 'a'));

    expect(glob($this->directory.'/*.json'))->toHaveCount(1);
});
