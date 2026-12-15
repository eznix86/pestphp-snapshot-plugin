<?php

declare(strict_types=1);

namespace Eznix86\PestphpSnapshotPlugin;

use JsonSerializable;
use Traversable;

final readonly class SnapshotText
{
    public static function fromValue(mixed $value): ?string
    {
        $text = match (true) {
            is_string($value) => $value,
            is_object($value) && method_exists($value, 'toSnapshot') => $value->toSnapshot(),
            is_object($value) && method_exists($value, '__toString') => $value->__toString(),
            is_object($value) && method_exists($value, 'toString') => $value->toString(),
            is_array($value) => json_encode($value, JSON_PRETTY_PRINT),
            $value instanceof Traversable => json_encode(iterator_to_array($value), JSON_PRETTY_PRINT),
            $value instanceof JsonSerializable => json_encode($value->jsonSerialize(), JSON_PRETTY_PRINT),
            is_object($value) && method_exists($value, 'toArray') => json_encode($value->toArray(), JSON_PRETTY_PRINT),
            default => null,
        };

        return is_string($text) && self::isText($text) ? self::normalize($text) : null;
    }

    public static function fromStored(string $stored): ?string
    {
        return self::isText($stored) ? self::normalize($stored) : null;
    }

    private static function isText(string $text): bool
    {
        return mb_check_encoding($text, 'UTF-8') && ! str_contains($text, "\0");
    }

    private static function normalize(string $text): string
    {
        return strtr($text, ["\r\n" => "\n", "\r" => "\n"]);
    }
}
