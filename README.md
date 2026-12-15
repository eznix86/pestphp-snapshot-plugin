# Pest Snapshot Plugin

Snapshot testing for Pest 5 with a readable review flow. It is inspired by [Birdie](https://github.com/giacomocavalieri/birdie) by Giacomo Cavalieri.

The plugin builds on Pest's own `toMatchSnapshot`. Storage, file names and the `--update-snapshots` flag stay the same. The plugin changes two things:

- A new snapshot fails the test until you accept it. This holds outside CI too.
- A changed text snapshot fails with a line diff.

## Install

```bash
composer require --dev eznix86/pestphp-snapshot-plugin
```

## Commit your snapshots

Commit `tests/.pest/snapshots`. Do not add it to `.gitignore`. A snapshot is the accepted result of a test, so the team must share it. CI fails on a missing snapshot, so a forgotten file shows up in the pull request.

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

## Format values before you snapshot

A reviewer reads text, so make the text easy to read. Four formatters turn a value into text inside the expectation. Then `toMatchSnapshot()` and the other string expectations chain after them.

### asChart

```php
$sales = ['Jan' => 120, 'Feb' => 180, 'Mar' => 150, 'Apr' => 240, 'May' => 300, 'Jun' => 270];

expect($sales)->asChart()->toMatchSnapshot();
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

The input is an array of label to number. By default the longest bar is 32 cells wide.

Pass `scale:` to draw one cell per `scale` units. Then a change to one number moves only its own bar, so the diff stays small. A bar can be longer than 32 cells, because nothing is hidden.

```php
$visits = ['Mon' => 1200, 'Tue' => 1850, 'Wed' => 960, 'Thu' => 2400];

expect($visits)->asChart(scale: 100)->toMatchSnapshot();
```

```
Mon │ ████████████ 1200
Tue │ ███████████████████ 1850
Wed │ ██████████ 960
Thu │ ████████████████████████ 2400
```

### asTable

```php
$lines = [
    ['item' => 'Standing desk', 'qty' => 2, 'unit' => number_format(549, 2), 'total' => number_format(1098, 2)],
    ['item' => 'Cable tray', 'qty' => 4, 'unit' => number_format(12.5, 2), 'total' => number_format(50, 2)],
    ['item' => 'Delivery', 'qty' => 1, 'unit' => number_format(40, 2), 'total' => number_format(40, 2)],
];

expect($lines)->asTable()->toMatchSnapshot();
```

```
item           qty    unit     total
------------------------------------
Standing desk    2  549.00  1,098.00
Cable tray       4   12.50     50.00
Delivery         1   40.00     40.00
```

The input is a list of rows with the same keys. A column is right aligned when every cell is a number or a formatted number such as `1,098.00`, `-12.5` or `20%`. Other columns are left aligned. `null` shows as empty.

### asSparkline

```php
expect([120, 180, 150, 240, 300, 270])->asSparkline()->toMatchSnapshot();
```

```
▁▃▂▆█▇
```

The input is a list of numbers. A flat series gives the lowest level.

Pass `scale:` to give each value the level `round(value / scale)`, so a change to one number moves only its own level. Values at or below zero get the lowest level. A value above `7 * scale` throws an `InvalidArgumentException` that names the value and the largest value the scale allows. Raise the scale when that happens. Nothing is clipped.

### asPlot

```php
expect(fn (float $t): float => $t * $t * (3 - 2 * $t))->asPlot(steps: 37, height: 32)->toMatchSnapshot();
```

```
                                  ●●●
                                ●●
                              ●●
                             ●
                            ●
                           ●
                          ●
                         ●
                        ●
                       ●
                      ●

                     ●
                    ●
                   ●

                  ●
                 ●
                ●
               ●

              ●
             ●
            ●
           ●
          ●
         ●
        ●
       ●
     ●●
   ●●
●●●
```

Each sample is one column with one dot. The top row is the highest value and the bottom row is the lowest. A changed sample only moves its own dot, so the diff touches only its old row and its new row.

The input is a list of numbers, or a callable with `steps:` of at least 2. The callable is sampled at `t = 0`, then evenly up to `t = 1`. By default the plot has 32 rows. Use `height:` to change it. A flat series is drawn on one row.

Pass `scale:` to put a value on level `round(value / scale)`. The plot then has one row per level, from the highest level to the lowest, with no cap. Negative values work. `scale:` and `height:` cannot be used together.

### asJson

```php
$body = '{"data":{"id":7,"name":"Ann","roles":["editor","owner"]},"meta":{"page":1,"total":1}}';

expect($body)->asJson()->toMatchSnapshot();
```

```
{
    "data": {
        "id": 7,
        "name": "Ann",
        "roles": [
            "editor",
            "owner"
        ]
    },
    "meta": {
        "page": 1,
        "total": 1
    }
}
```

The input is an array, an object, or a JSON string.

### Use a formatter alone

Each formatter is a small class with a `render()` method. It does not need `expect`.

```php
use Eznix86\PestphpSnapshotPlugin\Formatters\Chart;

$text = Chart::render(['Jan' => 120, 'Feb' => 180]);
```

The classes are `Chart`, `Table`, `Sparkline` and `Json`. They throw `InvalidArgumentException` on input they cannot draw, such as an empty array.

### Your own format

Write a function that returns a string, and snapshot the result. See [tests/Examples/OutputTest.php](tests/Examples/OutputTest.php) for an HTML page and a console status table. More examples are in [tests/Examples](tests/Examples).

## A new snapshot

```
-- new snapshot ----------------------------------------------------------------

  snapshot: tests/.pest/snapshots/Feature/PageTest/it_renders_the_page.snap

----+---------------------------------------------------------------------------
  1 + <h1>Hello</h1>
  2 + <p>Welcome back, Ann</p>
----+---------------------------------------------------------------------------

  Run Pest with --update-snapshots to accept it.
```

## A changed snapshot

```
-- mismatched snapshots --------------------------------------------------------

  snapshot: tests/.pest/snapshots/Feature/PageTest/it_renders_the_page.snap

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

New and changed snapshots are written. Pest marks those tests as incomplete. After the run, the plugin prints what changed in each text snapshot:

```
   WARN  Tests\Examples\NumbersChartTest
  … it draws monthly sales as horizontal bars → Snapshot updated at [tests/.pest/snapshots/… 0.01s
  … it draws monthly sales as a sparkline → Snapshot unchanged at [tests/.pest/snapshots/Examples/NumbersChartTest/it_draws_monthly_sales_as_a_sparkline.snap]
  … it snapshots a flat series with a bar chart and a titled sparkline → Snapshot unchanged at [tests/.pest/snapshots/Examples/NumbersChartTest/it_snapshots_a_flat_series_with_a_bar_chart_and_a_titled_sparkline.snap]. Snapshot unchanged at [tests/.pest/snapshots/Examples/NumbersChartTest/it_snapshots_a_flat_series_with_a_bar_chart_and_a_titled_sparkline__sparkline.snap]
  ────────────────────────────────────────────────────────────────────────────────────────────────
   INCOMPLETE  Tests\Examples\NumbersChartTest > it draws monthly sales as horizontal bars
  Snapshot updated at [tests/.pest/snapshots/Examples/NumbersChartTest/it_draws_monthly_sales_as_horizontal_bars.snap]

  ────────────────────────────────────────────────────────────────────────────────────────────────
   INCOMPLETE  Tests\Examples\NumbersChartTest > it draws monthly sales as a sparkline
  Snapshot unchanged at [tests/.pest/snapshots/Examples/NumbersChartTest/it_draws_monthly_sales_as_a_sparkline.snap]

  ────────────────────────────────────────────────────────────────────────────────────────────────
   INCOMPLETE  Tests\Examples\NumbersChartTest > it snapshots a flat series with a bar chart and…
  Snapshot unchanged at [tests/.pest/snapshots/Examples/NumbersChartTest/it_snapshots_a_flat_series_with_a_bar_chart_and_a_titled_sparkline.snap]. Snapshot unchanged at [tests/.pest/snapshots/Examples/NumbersChartTest/it_snapshots_a_flat_series_with_a_bar_chart_and_a_titled_sparkline__sparkline.snap]

  Tests:    3 incomplete (4 assertions)
  Duration: 0.14s

  Updated snapshots

-- mismatched snapshots --------------------------------------------------------

  snapshot: tests/.pest/snapshots/Examples/NumbersChartTest/it_draws_monthly_sales_as_horizontal_bars.snap

----+---------------------------------------------------------------------------
  1 | Jan │ █████████████ 120
  2 | Feb │ ███████████████████ 180
  3 - Mar │ ████████████████ 150
  3 + Mar │ ██████                60
  4 | Apr │ ██████████████████████████ 240
  5 | May │ ████████████████████████████████ 300
  6 | Jun │ █████████████████████████████ 270
----+---------------------------------------------------------------------------

  - accepted snapshot
  + new snapshot
```

Review the same changes in git, then commit the files. The summary also works with `--parallel`.

Binary snapshots, such as screenshots, are handled by Pest or by the plugin that made them. They get no text diff.

## Development

```bash
composer install
composer test
```

## License

MIT. See [LICENSE.md](LICENSE.md).
