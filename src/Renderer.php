<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

final readonly class Renderer
{
    private const int WIDTH = 80;

    public function __construct(private bool $colors = false) {}

    public static function detect(): self
    {
        return new self(getenv('NO_COLOR') === false && (getenv('FORCE_COLOR') !== false || self::isTerminal()));
    }

    public function newSnapshot(string $path, string $content, bool $hint = true): string
    {
        $lines = [];

        foreach (explode("\n", $content) as $i => $text) {
            $lines[] = new DiffLine(LineKind::New, $i + 1, $text);
        }

        return $this->box('new snapshot', $path, $lines, $hint ? ['Run Pest with --update-snapshots to accept it.'] : []);
    }

    public function mismatch(string $path, string $old, string $new, bool $hint = true): string
    {
        return $this->box(
            'mismatched snapshots',
            $path,
            Diff::lines($old, $new),
            ['- accepted snapshot', '+ new snapshot', ...($hint ? ['Run Pest with --update-snapshots to accept the change.'] : [])],
        );
    }

    /**
     * @param  list<DiffLine>  $lines
     * @param  list<string>  $notes
     */
    private function box(string $heading, string $path, array $lines, array $notes): string
    {
        $gutter = strlen((string) max(1, ...array_map(static fn (DiffLine $line): int => $line->number, $lines))) + 2;

        $out = ['-- '.$heading.' '.str_repeat('-', max(0, self::WIDTH - 4 - strlen($heading))), '', '  snapshot: '.$path, '', $this->rule($gutter)];

        foreach ($lines as $line) {
            $out[] = $this->row($line, $gutter);
        }

        $out[] = $this->rule($gutter);
        $out[] = '';

        foreach ($notes as $note) {
            $out[] = '  '.$note;
        }

        return implode("\n", $out);
    }

    private function row(DiffLine $line, int $gutter): string
    {
        $number = str_pad((string) $line->number, $gutter, ' ', STR_PAD_LEFT);

        return match ($line->kind) {
            LineKind::New => $this->paint(rtrim($number.' + '.$line->text), '32'),
            LineKind::Old => $this->paint(rtrim($number.' - '.$line->text), '31'),
            LineKind::Shared => $this->paint($number, '2').rtrim(' | '.$line->text),
        };
    }

    private function rule(int $gutter): string
    {
        return str_repeat('-', $gutter + 1).'+'.str_repeat('-', self::WIDTH - $gutter - 2);
    }

    private function paint(string $text, string $code): string
    {
        return $this->colors ? "\e[{$code}m{$text}\e[0m" : $text;
    }

    private static function isTerminal(): bool
    {
        return defined('STDOUT') && stream_isatty(STDOUT);
    }
}
