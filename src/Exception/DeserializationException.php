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
 * Thrown during string → object deserialization failures.
 */
class DeserializationException extends SerializerException
{
    /**
     * Create for a specific class.
     *
     * @param class-string $class
     */
    public static function forClass(string $class, ?\Throwable $previous = null): self
    {
        return new self("Failed to deserialize into {$class}", 0, $previous);
    }

    /**
     * Create for a missing required property.
     */
    public static function missingProperty(string $class, string $property): self
    {
        return new self("Missing required property {$class}::\${$property} in input data");
    }

    /**
     * Create for a type mismatch.
     */
    public static function typeMismatch(string $class, string $property, string $expected, string $got): self
    {
        return new self(
            "Type mismatch on {$class}::\${$property}: expected {$expected}, got {$got}",
        );
    }

    /**
     * Create for invalid input data.
     */
    public static function invalidData(string $message, ?\Throwable $previous = null): self
    {
        return new self("Invalid input data: {$message}", 0, $previous);
    }
}
