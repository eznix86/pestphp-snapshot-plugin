<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Renderer;

it('draws a new snapshot box with its path and numbered lines', function (): void {
    $content = <<<'EOF'
    one
    two
    EOF;

    expect((new Renderer)->newSnapshot('tests/.pest/snapshots/a.snap', $content))
        ->toContain('new snapshot')
        ->toContain('snapshot: tests/.pest/snapshots/a.snap')
        ->toContain('1 + one')
        ->toContain('2 + two')
        ->not->toContain("\e[");
});

it('draws a mismatch with removed and added lines', function (): void {
    expect((new Renderer)->mismatch('a.snap', 'old', 'new'))
        ->toContain('mismatched snapshots')
        ->toContain('1 - old')
        ->toContain('1 + new');
});

it('adds colours only when asked to', function (): void {
    expect((new Renderer(colors: true))->newSnapshot('a.snap', 'x'))->toContain("\e[32m");
});

it('leaves no trailing space after the marker of an empty line', function (): void {
    $old = <<<'EOF'
        a

        b
        EOF;
    $new = <<<'EOF'
        a

        c
        EOF;

    $box = (new Renderer)->mismatch('a.snap', $old, $new);

    expect($box)->not->toMatch('/ +$/m');
});
