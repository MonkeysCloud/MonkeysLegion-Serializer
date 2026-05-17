<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Normalizer;

use MonkeysLegion\Serializer\Contracts\NormalizerInterface;
use MonkeysLegion\Serializer\DTO\SerializationContext;

/**
 * Normalizes arrays/collections of objects using a delegate normalizer.
 */
final class CollectionNormalizer implements NormalizerInterface
{
    public function __construct(
        private readonly ObjectNormalizer $objectNormalizer,
    ) {}

    /**
     * @param object $object Expects an iterable wrapper or stdClass with array-like structure.
     * @return array<string, mixed>
     */
    public function normalize(object $object, SerializationContext $context): array
    {
        // Delegate to the object normalizer for each item
        return $this->objectNormalizer->normalize($object, $context);
    }

    public function supportsNormalization(object $object): bool
    {
        return $object instanceof \Traversable;
    }

    /**
     * Normalize a list of objects.
     *
     * @param list<object> $items
     * @return list<array<string, mixed>>
     */
    public function normalizeList(array $items, SerializationContext $context): array
    {
        return array_map(
            fn(object $item): array => $this->objectNormalizer->normalize($item, $context),
            $items,
        );
    }
}
