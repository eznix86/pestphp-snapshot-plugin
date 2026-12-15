# Pest Snapshot Plugin

Snapshot testing for Pest 5 with a readable review flow. It is inspired by [Birdie](https://github.com/giacomocavalieri/birdie) by Giacomo Cavalieri.

The plugin builds on Pest's own `toMatchSnapshot`. Storage, file names and the `--update-snapshots` flag stay the same. The plugin changes two things:

- A new snapshot fails the test until you accept it. This holds outside CI too.
- A changed text snapshot fails with a line diff.

## Install

```bash
composer require --dev eznix86/pestphp-snapshot-plugin
```

## Use

```php
use function Eznix86\PestphpSnapshotPlugin\assertMatchesSnapshot;

it('renders the page', function () {
    expect($html)->toMatchSnapshot();

    $this->assertMatchesSnapshot($header, 'page header');

    assertMatchesSnapshot($footer, 'page footer');
});
```

A second `toMatchSnapshot()` call in one test is stored as `__2`. A title is stored as `__title`. Snapshots live in `tests/.pest/snapshots`.

`toMatchSnapshot(string $message = '', ?string $as = null)` keeps the signature of Pest.

## Examples

Do not snapshot a raw value. Turn it into text that a person can review. Then a diff shows the change at a glance. This is the idea behind Birdie.

### A chart

```php
it('draws monthly sales as horizontal bars', function () {
    expect(firstHalf()->bars())->toMatchSnapshot();
});
```

```
Jan │ █████████████ 120
Feb │ ███████████████████ 180
Mar │ ████████████████ 150
Apr │ ██████████████████████████ 240
May │ ████████████████████████████████ 300
Jun │ █████████████████████████████ 270
```

Change one number, and one bar moves in the diff:

```
----+---------------------------------------------------------------------------
  1 | Jan │ █████████████ 120
  2 | Feb │ ███████████████████ 180
  3 | Mar │ ████████████████ 150
  4 - Apr │ ██████████████████████████ 240
  4 + Apr │ ██████████    90
  5 | May │ ████████████████████████████████ 300
  6 | Jun │ █████████████████████████████ 270
----+---------------------------------------------------------------------------
```

### A diagnostic

```php
it('points at the bad token in a config file', function () {
    $diagnostic = new Diagnostic('unknown key', 'config/app.php', $source, 3, 5, 7, 'did you mean "debug"?');

    expect($diagnostic->render())->toMatchSnapshot();
});
```

```
error: unknown key
  ╭─ config/app.php
  │
2 │     'name' => 'shop',
3 │     'debgu' => true,
  │     ^^^^^^^ did you mean "debug"?
```

### An invoice

```php
it('renders an invoice with subtotal, VAT and total', function () {
    expect($invoice->render())->toMatchSnapshot();
});
```

```
Invoice 2024-0042

Description    Qty    Unit     Total
------------------------------------
Standing desk    2  549.00  1,098.00
Cable tray       4   12.50     50.00
Delivery         1   40.00     40.00
------------------------------------
Subtotal                    1,188.00
VAT 20%                       237.60
Total                       1,425.60
```

More examples are in [tests/Examples](tests/Examples): HTML, JSON and console output. Their snapshots are committed in `tests/.pest/snapshots/Examples`.

## A new snapshot

```
-- new snapshot ----------------------------------------------------------------

  snapshot: tests/.pest/snapshots/Demo/PageTest/it_renders_the_page.snap

----+---------------------------------------------------------------------------
  1 + <h1>Hello</h1>
  2 + <p>Welcome back, Ann</p>
----+---------------------------------------------------------------------------

  Run Pest with --update-snapshots to accept it.
```

## A changed snapshot

```
-- mismatched snapshots --------------------------------------------------------

  snapshot: tests/.pest/snapshots/Demo/PageTest/it_renders_the_page.snap

----+---------------------------------------------------------------------------
  1 | <h1>Hello</h1>
  2 - <p>Welcome back, Ann</p>
  2 + <p>Welcome back, Bob</p>
----+---------------------------------------------------------------------------

  - accepted snapshot
  + new snapshot
  Run Pest with --update-snapshots to accept the change.
```

Colours show only when the terminal supports them.

## Accept snapshots

```bash
vendor/bin/pest --update-snapshots
```

New and changed snapshots are written. Pest marks those tests as incomplete. Run the tests again, review the diff in git, then commit the files.

Binary snapshots, such as screenshots, are handled by Pest or by the plugin that made them. They get no text diff.

## Development

```bash
composer install
composer test
```

## License

MIT. See [LICENSE.md](LICENSE.md).
