<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Normalizer;

/**
 * Handles BackedEnum ↔ scalar conversion.
 */
final class EnumNormalizer
{
    /**
     * Normalize a backed enum to its scalar value.
     */
    public function normalize(\BackedEnum $enum): string|int
    {
        return $enum->value;
    }

    /**
     * Denormalize a scalar value into a backed enum.
     *
     * @param class-string $class
     */
    public function denormalize(mixed $raw, string $class): \BackedEnum
    {
        if ($raw instanceof \BackedEnum) {
            return $raw;
        }

        if (!enum_exists($class)) {
            throw new \InvalidArgumentException("Class {$class} is not an enum");
        }

        if (!is_int($raw) && !is_string($raw)) {
            throw new \InvalidArgumentException('Enum value must be string or int, got ' . get_debug_type($raw));
        }

        /** @var class-string<\BackedEnum> $class */
        $result = $class::tryFrom($raw);

        if ($result === null) {
            throw new \InvalidArgumentException(
                "Invalid value for enum {$class}: " . var_export($raw, true),
            );
        }

        return $result;
    }
}
