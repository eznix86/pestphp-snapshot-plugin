<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Diff;
use Eznix86\PestphpSnapshotPlugin\DiffLine;
use Eznix86\PestphpSnapshotPlugin\LineKind;

/**
 * @return list<string>
 */
function summarize(string $old, string $new): array
{
    return array_map(
        static fn (DiffLine $line): string => $line->number.match ($line->kind) {
            LineKind::Shared => ' = ',
            LineKind::Old => ' - ',
            LineKind::New => ' + ',
        }.$line->text,
        Diff::lines($old, $new),
    );
}

it('marks identical text as shared', function (): void {
    $text = <<<'EOF'
    a
    b
    EOF;

    expect(summarize($text, $text))->toBe(['1 = a', '2 = b']);
});

it('marks a replaced line as old then new', function (): void {
    $old = <<<'EOF'
    a
    b
    c
    EOF;
    $new = <<<'EOF'
    a
    x
    c
    EOF;

    expect(summarize($old, $new))->toBe(['1 = a', '2 - b', '2 + x', '3 = c']);
});

it('marks added and removed lines', function (): void {
    $short = <<<'EOF'
    a
    c
    EOF;
    $long = <<<'EOF'
    a
    b
    c
    EOF;

    expect(summarize($short, $long))->toBe(['1 = a', '2 + b', '3 = c'])
        ->and(summarize($long, $short))->toBe(['1 = a', '2 - b', '2 = c']);
});

it('diffs against an empty text', function (): void {
    $new = <<<'EOF'
    a
    b
    EOF;

    expect(summarize('', $new))->toBe(['1 - ', '1 + a', '2 + b']);
});

it('keeps the longest common subsequence in the middle', function (): void {
    $old = <<<'EOF'
    a
    b
    c
    d
    e
    EOF;
    $new = <<<'EOF'
    a
    c
    x
    e
    EOF;

    expect(summarize($old, $new))->toBe(['1 = a', '2 - b', '2 = c', '4 - d', '3 + x', '4 = e']);
});
