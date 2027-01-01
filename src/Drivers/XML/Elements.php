<?php namespace WPKG\Drivers\XML;

use InvalidArgumentException;

/** @internal */
final class Elements
{
    /** Normalize a single element or a list of repeated elements. */
    public static function all(array $elements): array
    {
        return array_is_list($elements) ? $elements : [$elements];
    }

    public static function requireAttribute(array $attributes, string $key): string
    {
        return $attributes[$key] ?? throw new InvalidArgumentException("Missing WPKG XML attribute: $key.");
    }
}
