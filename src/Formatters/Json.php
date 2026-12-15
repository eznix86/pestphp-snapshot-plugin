<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin\Formatters;

use JsonException;

final readonly class Json
{
    private const int FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    /**
     * @throws JsonException
     */
    public static function render(mixed $value): string
    {
        return json_encode(is_string($value) ? self::decode($value) : $value, self::FLAGS);
    }

    private static function decode(string $text): mixed
    {
        return json_validate($text) ? json_decode($text) : $text;
    }
}
