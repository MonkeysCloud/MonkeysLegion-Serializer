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
 * Handles DateTimeInterface ↔ string conversion.
 */
final class DateTimeNormalizer
{
    /**
     * Format a DateTime object to a string.
     */
    public function normalize(\DateTimeInterface $value, string $format = \DateTimeInterface::ATOM): string
    {
        return $value->format($format);
    }

    /**
     * Parse a date string into a DateTime object.
     *
     * @param class-string $class DateTimeImmutable or DateTime.
     */
    public function denormalize(mixed $raw, string $class, string $format = \DateTimeInterface::ATOM): \DateTimeInterface
    {
        if ($raw instanceof \DateTimeInterface) {
            return $raw;
        }

        if (is_string($raw)) {
            $dateStr = $raw;
        } elseif (is_int($raw) || is_float($raw)) {
            $dateStr = (string) $raw;
        } else {
            throw new \InvalidArgumentException('Cannot parse date from type ' . get_debug_type($raw));
        }

        // Try exact format first
        if ($class === \DateTimeImmutable::class || is_subclass_of($class, \DateTimeImmutable::class)) {
            $result = \DateTimeImmutable::createFromFormat($format, $dateStr);
            if ($result !== false) {
                return $result;
            }
            // Fallback to flexible parsing
            return new \DateTimeImmutable($dateStr);
        }

        $result = \DateTime::createFromFormat($format, $dateStr);
        if ($result !== false) {
            return $result;
        }

        return new \DateTime($dateStr);
    }
}
