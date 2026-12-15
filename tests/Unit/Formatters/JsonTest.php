<?php

declare(strict_types=1);

use Eznix86\PestphpSnapshotPlugin\Formatters\Json;

it('pretty prints arrays without escaping slashes or unicode', function (): void {
    $expected = <<<'EOF'
    {
        "url": "https://example.com/a",
        "name": "Zoë",
        "tags": [
            "a",
            "b"
        ]
    }
    EOF;

    expect(Json::render(['url' => 'https://example.com/a', 'name' => 'Zoë', 'tags' => ['a', 'b']]))->toBe($expected);
});

it('decodes a JSON string and encodes it again', function (): void {
    $expected = <<<'EOF'
    {
        "id": 7,
        "ok": true
    }
    EOF;

    expect(Json::render('{"id":7,"ok":true}'))->toBe($expected);
});

it('keeps a string that is not JSON as a JSON string', function (): void {
    expect(Json::render('hello'))->toBe('"hello"');
});

it('fails on values JSON cannot encode', function (): void {
    expect(fn (): string => Json::render(NAN))->toThrow(JsonException::class);
});
