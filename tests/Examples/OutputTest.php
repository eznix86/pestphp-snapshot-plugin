<?php

declare(strict_types=1);

final readonly class ProfilePage
{
    /**
     * @param  list<string>  $roles
     */
    public function __construct(private string $name, private array $roles) {}

    public function html(): string
    {
        $items = implode("\n", array_map(
            fn (string $role): string => '    <li>'.htmlspecialchars($role).'</li>',
            $this->roles,
        ));

        return <<<HTML
        <article class="profile">
          <h1>{$this->escaped()}</h1>
          <ul>
        {$items}
          </ul>
        </article>
        HTML;
    }

    private function escaped(): string
    {
        return htmlspecialchars($this->name);
    }
}

final readonly class StatusTable
{
    /**
     * @param  array<string, string>  $services
     */
    public function __construct(private array $services) {}

    public function render(): string
    {
        $width = max(array_map(strlen(...), array_keys($this->services)));
        $rule = '+-'.str_repeat('-', $width).'-+--------+';
        $out = [$rule, '| '.str_pad('Service', $width).' | Status |', $rule];

        foreach ($this->services as $name => $status) {
            $out[] = '| '.str_pad($name, $width).' | '.str_pad($status, 6).' |';
        }

        $out[] = $rule;

        return implode("\n", $out);
    }
}

it('renders a profile page and escapes the name', function (): void {
    $page = new ProfilePage('Ann <Admin>', ['editor', 'reviewer & owner']);

    expect($page->html())->toMatchSnapshot();
});

it('renders an API response as pretty JSON', function (): void {
    $response = [
        'data' => ['id' => 7, 'name' => 'Ann', 'roles' => ['editor', 'owner']],
        'meta' => ['page' => 1, 'total' => 1],
    ];

    $this->assertMatchesSnapshot(json_encode($response, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
});

it('renders console command output as a status table', function (): void {
    $table = new StatusTable(['database' => 'up', 'cache' => 'up', 'queue' => 'down']);

    expect($table->render())->toMatchSnapshot();
});
