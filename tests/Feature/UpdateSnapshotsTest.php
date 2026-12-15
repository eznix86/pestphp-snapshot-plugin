<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Plugin;
use Eznix86\PestphpSnapshotPlugin\SnapshotChange;
use Eznix86\PestphpSnapshotPlugin\Tests\Support\SnapshotSandbox;
use Pest\Mixins\Expectation as PestExpectation;
use Pest\TestSuite;

beforeEach(function (): void {
    $this->sandbox = SnapshotSandbox::create();
});

afterEach(function (): void {
    $this->sandbox->destroy();
});

it('records old and new content and writes the new one when a text snapshot changes', function (): void {
    $this->sandbox->updating();
    expect('before')->toMatchSnapshot();
    Plugin::changes()->flush();
    $this->sandbox->updating();

    expect('after')->toMatchSnapshot();

    $stored = TestSuite::getInstance()->snapshots->current()->read();
    $changes = Plugin::changes()->flush();
    $messages = $this->sandbox->recordedChanges();
    $this->sandbox->updating(false);

    expect($stored)->toBe('after')
        ->and($changes)->toHaveCount(1)
        ->and($changes[0]->old)->toBe('before')
        ->and($changes[0]->new)->toBe('after')
        ->and($messages)->toHaveCount(1)
        ->and($messages[0])->toStartWith('Snapshot updated at [')->not->toContain("\n");
});

it('records the content of a created text snapshot', function (): void {
    $html = <<<'EOF'
    <h1>Hello</h1>
    <p>World</p>
    EOF;
    $this->sandbox->updating();

    expect($html)->toMatchSnapshot();

    $stored = TestSuite::getInstance()->snapshots->current()->read();
    $changes = Plugin::changes()->flush();
    $messages = $this->sandbox->recordedChanges();
    $this->sandbox->updating(false);

    expect($stored)->toBe($html)
        ->and($changes)->toHaveCount(1)
        ->and($changes[0]->old)->toBeNull()
        ->and($changes[0]->new)->toBe($html)
        ->and($messages[0])->toStartWith('Snapshot created at [')->not->toContain("\n");
});

it('records nothing and keeps the unchanged message when nothing changed', function (): void {
    $this->sandbox->updating();
    expect('same')->toMatchSnapshot();
    Plugin::changes()->flush();
    $this->sandbox->updating();

    expect('same')->toMatchSnapshot();

    $changes = Plugin::changes()->flush();
    $messages = $this->sandbox->recordedChanges();
    $this->sandbox->updating(false);

    expect($changes)->toBeEmpty()->and($messages)->toHaveCount(1)->and($messages[0])->toStartWith('Snapshot unchanged at [');
});

it('leaves binary values to Pest and records nothing', function (): void {
    $png = "\x89PNG\r\n\x1a\n\x00\xff";
    $this->sandbox->updating();
    expect($png)->toMatchSnapshot();
    $this->sandbox->updating();
    expect($png."\x01")->toMatchSnapshot();

    $stored = TestSuite::getInstance()->snapshots->current()->read();
    $changes = Plugin::changes()->flush();
    $messages = $this->sandbox->recordedChanges();
    $this->sandbox->updating(false);

    expect($stored)->toBe($png."\x01")
        ->and($changes)->toBeEmpty()
        ->and($messages[0])->toStartWith('Snapshot updated at [');
});

it('keeps the numbering while updating', function (): void {
    $this->sandbox->updating();

    expect('first')->toMatchSnapshot()
        ->and('second')->toMatchSnapshot();

    $changes = Plugin::changes()->flush();
    $files = $this->sandbox->files();
    $this->sandbox->updating(false);

    expect($files)->toBe([
        'it_keeps_the_numbering_while_updating.snap',
        'it_keeps_the_numbering_while_updating__2.snap',
    ])->and(array_map(static fn (SnapshotChange $change): string => $change->new, $changes))->toBe(['first', 'second']);
});

it('writes the same bytes as Pest for the same value', function (mixed $value): void {
    $this->sandbox->updating();

    expect($value)->toMatchSnapshot(as: 'ours');
    new PestExpectation($value)->toMatchSnapshot(as: 'pest');

    $snapshots = TestSuite::getInstance()->snapshots;
    $ours = $snapshots->named('ours')->read();
    $pest = $snapshots->named('pest')->read();
    $this->sandbox->updating(false);

    expect($ours)->toBe($pest);
})->with([
    'text with CRLF' => ["a\r\nb\r\n"],
    'array' => [['a' => 1, 'b' => [true, null]]],
    'stringable' => [new class implements Stringable
    {
        public function __toString(): string
        {
            return "line 1\nline 2";
        }
    }],
]);
