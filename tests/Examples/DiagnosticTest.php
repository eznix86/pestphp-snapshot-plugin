<?php

declare(strict_types=1);

final readonly class Diagnostic
{
    public function __construct(
        private string $message,
        private string $file,
        private string $source,
        private int $line,
        private int $column,
        private int $length,
        private string $label,
    ) {}

    public function render(): string
    {
        $lines = explode("\n", $this->source);
        $first = max(1, $this->line - 1);
        $gutter = str_repeat(' ', strlen((string) $this->line));

        $out = ['error: '.$this->message, $gutter.' ╭─ '.$this->file, $gutter.' │'];

        for ($number = $first; $number <= $this->line; $number++) {
            $out[] = str_pad((string) $number, strlen($gutter), ' ', STR_PAD_LEFT).' │ '.$lines[$number - 1];
        }

        $out[] = $gutter.' │ '.str_repeat(' ', $this->column - 1).str_repeat('^', $this->length).' '.$this->label;

        return implode("\n", $out);
    }
}

it('points at the bad token in a config file', function (): void {
    $source = <<<'EOF'
    return [
        'name' => 'shop',
        'debgu' => true,
    ];
    EOF;

    $diagnostic = new Diagnostic('unknown key', 'config/app.php', $source, 3, 5, 7, 'did you mean "debug"?');

    expect($diagnostic->render())->toMatchSnapshot();
});

it('aligns the gutter when line numbers have two digits', function (): void {
    $source = implode("\n", array_map(static fn (int $n): string => 'line '.$n, range(1, 12)));

    $diagnostic = new Diagnostic('value out of range', 'config/limits.php', $source, 10, 6, 2, 'must be between 1 and 9');

    $this->assertMatchesSnapshot($diagnostic->render());
});
