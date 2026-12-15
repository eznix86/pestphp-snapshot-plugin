<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Tests\Support\SnapshotSandbox;
use Pest\Mixins\Expectation;
use PHPUnit\Framework\AssertionFailedError;

use function Eznix86\PestphpSnapshotPlugin\assertMatchesSnapshot;

beforeEach(function (): void {
    $this->sandbox = SnapshotSandbox::create();
});

afterEach(function (): void {
    $this->sandbox->destroy();
});

function failureOf(Closure $callback): string
{
    try {
        $callback();
    } catch (AssertionFailedError $error) {
        return $error->getMessage();
    }

    throw new LogicException('The callback did not fail.');
}

it('fails a new snapshot until it is accepted, and shows its content', function (): void {
    $html = <<<'EOF'
    <h1>Hello</h1>
    <p>World</p>
    EOF;

    $message = failureOf(fn (): Expectation => expect($html)->toMatchSnapshot());

    expect($message)
        ->toContain('new snapshot')
        ->toContain('1 + <h1>Hello</h1>')
        ->toContain('2 + <p>World</p>')
        ->toContain('--update-snapshots')
        ->and($this->sandbox->files())->toBe([]);
});

it('writes a new snapshot and passes when updating snapshots', function (): void {
    $this->sandbox->updating();

    expect('first')->toMatchSnapshot();

    $files = $this->sandbox->files();
    $this->sandbox->updating(false);

    expect($files)->toBe(['it_writes_a_new_snapshot_and_passes_when_updating_snapshots.snap']);
});

it('passes once the snapshot is accepted', function (): void {
    $this->sandbox->updating();
    expect('stable')->toMatchSnapshot();
    $this->sandbox->updating(false);

    $expectation = expect('stable');

    expect($expectation->toMatchSnapshot())->toBe($expectation);
});

it('fails a changed text snapshot with a line diff and a hint', function (): void {
    $old = <<<'EOF'
    one
    two
    three
    EOF;
    $new = <<<'EOF'
    one
    2
    three
    EOF;
    $this->sandbox->updating();
    expect($old)->toMatchSnapshot();
    $this->sandbox->updating(false);

    $message = failureOf(fn (): Expectation => expect($new)->toMatchSnapshot());

    expect($message)
        ->toContain('mismatched snapshots')
        ->toContain('2 - two')
        ->toContain('2 + 2')
        ->toContain('3 | three')
        ->toEndWith("Run Pest with --update-snapshots to accept the change.\n");
});

it('overwrites a changed snapshot when updating snapshots', function (): void {
    $this->sandbox->updating();
    expect('before')->toMatchSnapshot()
        ->and('after')->toMatchSnapshot(as: 'again');
    $this->sandbox->updating(false);

    expect('after')->toMatchSnapshot(as: 'again');
});

it('numbers a second snapshot in the same test without skipping a slot', function (): void {
    $this->sandbox->updating();
    expect('first')->toMatchSnapshot()
        ->and('second')->toMatchSnapshot();
    $this->sandbox->updating(false);

    expect($this->sandbox->files())->toBe([
        'it_numbers_a_second_snapshot_in_the_same_test_without_skipping_a_slot.snap',
        'it_numbers_a_second_snapshot_in_the_same_test_without_skipping_a_slot__2.snap',
    ]);
});

it('keeps the numbering when a named snapshot sits between two numbered ones', function (): void {
    $this->sandbox->updating();
    expect('one')->toMatchSnapshot()
        ->and('named')->toMatchSnapshot(as: 'header')
        ->and('two')->toMatchSnapshot();
    $this->sandbox->updating(false);

    expect($this->sandbox->files())->toBe([
        'it_keeps_the_numbering_when_a_named_snapshot_sits_between_two_numbered_ones.snap',
        'it_keeps_the_numbering_when_a_named_snapshot_sits_between_two_numbered_ones__2.snap',
        'it_keeps_the_numbering_when_a_named_snapshot_sits_between_two_numbered_ones__header.snap',
    ]);
});

it('fails the second snapshot of a test on its own slot', function (): void {
    $this->sandbox->updating();
    expect('first')->toMatchSnapshot()
        ->and('second')->toMatchSnapshot();
    $this->sandbox->updating(false);

    expect('first')->toMatchSnapshot();
    $message = failureOf(fn (): Expectation => expect('changed')->toMatchSnapshot());

    expect($message)->toContain('__2.snap')->toContain('1 - second')->toContain('1 + changed');
});

it('snapshots arrays as pretty JSON', function (): void {
    $message = failureOf(fn (): Expectation => expect(['a' => 1])->toMatchSnapshot());

    expect($message)->toContain('2 +     "a": 1');
});

it('uses the given message in front of the report', function (): void {
    $message = failureOf(fn (): Expectation => expect('x')->toMatchSnapshot('the home page'));

    expect($message)->toStartWith(<<<'EOF'
        the home page

        -- new snapshot
        EOF);
});

it('leaves binary snapshots to Pest', function (): void {
    $png = "\x89PNG\r\n\x1a\n\x00\x00\xff\xfe";
    $this->sandbox->updating();
    expect($png)->toMatchSnapshot();
    $this->sandbox->updating(false);

    $changed = failureOf(fn (): Expectation => expect($png."\x01")->toMatchSnapshot());
    $missing = failureOf(fn (): Expectation => expect($png)->toMatchSnapshot(as: 'other'));

    expect($changed)->toContain('Failed asserting that the string value matches its snapshot')->not->toContain('mismatched snapshots')
        ->and($missing)->toContain('Snapshot is missing')->not->toContain('new snapshot');
});

it('is reached through the trait and the function', function (): void {
    $this->sandbox->updating();
    $this->assertMatchesSnapshot('through the trait');
    $this->assertMatchesSnapshot('with a title', 'page header');
    assertMatchesSnapshot('through the function', 'footer');
    $this->sandbox->updating(false);

    $this->assertMatchesSnapshot('through the trait');
    $this->assertMatchesSnapshot('with a title', 'page header');
    assertMatchesSnapshot('through the function', 'footer');

    expect($this->sandbox->files())->toContain(
        'it_is_reached_through_the_trait_and_the_function__page_header.snap',
        'it_is_reached_through_the_trait_and_the_function__footer.snap',
    );
});

it('fails a new snapshot through the trait', function (): void {
    expect(failureOf(fn () => $this->assertMatchesSnapshot('x', 'brand new')))->toContain('new snapshot');
});
