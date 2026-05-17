<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Contracts;

use MonkeysLegion\Serializer\DTO\DeserializationContext;

/**
 * Convert an associative array into an object (array → object).
 */
interface DenormalizerInterface
{
    /**
     * Denormalize data into an object of the given class.
     *
     * @param array<string, mixed> $data
     * @param class-string         $class
     */
    public function denormalize(array $data, string $class, DeserializationContext $context): object;

    /**
     * Whether this denormalizer supports the given class.
     *
     * @param class-string $class
     */
    public function supportsDenormalization(string $class): bool;
}
