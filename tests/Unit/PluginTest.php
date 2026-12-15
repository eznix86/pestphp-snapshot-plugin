<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Plugin;
use Eznix86\PestphpSnapshotPlugin\Renderer;
use Eznix86\PestphpSnapshotPlugin\SnapshotChange;
use Eznix86\PestphpSnapshotPlugin\Tests\Support\SnapshotSandbox;
use Symfony\Component\Console\Output\BufferedOutput;

beforeEach(function (): void {
    $this->output = new BufferedOutput;
    $this->plugin = new Plugin($this->output);
    Plugin::changes()->record(new SnapshotChange('a.snap', 'old', 'new'));
    Plugin::changes()->record(new SnapshotChange('b.snap', null, '<h1>Hi</h1>'));
});

afterEach(function (): void {
    Plugin::changes()->flush();
});

it('prints a diff for a changed snapshot and a box for a new one', function (): void {
    $summary = $this->plugin->summary(false, false, true, new Renderer);

    expect($summary)
        ->toContain('Updated snapshots')
        ->toContain('mismatched snapshots')
        ->toContain('1 - old')
        ->toContain('1 + new')
        ->toContain('new snapshot')
        ->toContain('1 + <h1>Hi</h1>')
        ->not->toContain('--update-snapshots');
});

it('prints nothing when Pest is not updating', function (): void {
    expect($this->plugin->summary(false, false, false, new Renderer))->toBe('');
});

it('prints nothing when there are no changes', function (): void {
    Plugin::changes()->flush();

    expect($this->plugin->summary(false, false, true, new Renderer))->toBe('');
});

it('prints nothing in a parallel worker', function (): void {
    expect($this->plugin->summary(true, true, true, new Renderer))->toBe('');
});

it('prints one line in the main process of a parallel run', function (): void {
    expect($this->plugin->summary(true, false, true, new Renderer))
        ->toBe("\n  Run without --parallel to see the snapshot diffs.\n");
});

it('writes the summary raw so markup in snapshots is not parsed', function (): void {
    $sandbox = SnapshotSandbox::create();
    $sandbox->updating();

    $this->plugin->write(parallel: false, worker: false, updating: true);
    $sandbox->updating(false);
    $sandbox->destroy();

    expect($this->output->fetch())->toContain('1 + <h1>Hi</h1>');
});

it('colours the summary only on a decorated output', function (bool $decorated, bool $coloured): void {
    $sandbox = SnapshotSandbox::create();
    $sandbox->updating();
    $output = new BufferedOutput(decorated: $decorated);

    new Plugin($output)->write(parallel: false, worker: false, updating: true);
    $sandbox->updating(false);
    $sandbox->destroy();

    expect(str_contains($output->fetch(), "\e["))->toBe($coloured);
})->with([
    'plain output' => [false, false],
    'decorated output' => [true, true],
]);
