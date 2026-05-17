<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Exception;

/**
 * Thrown during object → string serialization failures.
 */
class SerializationException extends SerializerException
{
    /**
     * Create for a specific class.
     *
     * @param class-string $class
     */
    public static function forClass(string $class, ?\Throwable $previous = null): self
    {
        return new self("Failed to serialize object of type {$class}", 0, $previous);
    }

    /**
     * Create for a specific property.
     */
    public static function forProperty(string $class, string $property, ?\Throwable $previous = null): self
    {
        return new self("Failed to serialize property {$class}::\${$property}", 0, $previous);
    }

    /**
     * Create for an unsupported format.
     */
    public static function unsupportedFormat(string $format): self
    {
        return new self("Unsupported serialization format: {$format}");
    }
}
