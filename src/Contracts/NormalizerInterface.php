<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Contracts;

use MonkeysLegion\Serializer\DTO\SerializationContext;

/**
 * Convert an object into an associative array (object → array).
 */
interface NormalizerInterface
{
    /**
     * Normalize an object to an associative array.
     *
     * @return array<string, mixed>
     */
    public function normalize(object $object, SerializationContext $context): array;

    /**
     * Whether this normalizer supports the given object.
     */
    public function supportsNormalization(object $object): bool;
}
