<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Normalizer;

use MonkeysLegion\Serializer\Contracts\DenormalizerInterface;
use MonkeysLegion\Serializer\Contracts\NormalizerInterface;
use MonkeysLegion\Serializer\DTO\DeserializationContext;
use MonkeysLegion\Serializer\DTO\SerializationContext;
use MonkeysLegion\Serializer\Metadata\MetadataFactory;
use MonkeysLegion\Serializer\Metadata\PropertyMetadata;

use ReflectionClass;

/**
 * Core normalizer: handles PHP 8.4 objects with property hooks,
 * readonly properties, constructor promotion, groups, ignore, etc.
 */
final class ObjectNormalizer implements NormalizerInterface, DenormalizerInterface
{
    private readonly DateTimeNormalizer $dateTimeNorm;
    private readonly EnumNormalizer $enumNorm;

    public function __construct(
        private readonly MetadataFactory $metadata,
    ) {
        $this->dateTimeNorm = new DateTimeNormalizer();
        $this->enumNorm = new EnumNormalizer();
    }

    // ── Normalization (object → array) ─────────────────────────

    public function normalize(object $object, SerializationContext $context): array
    {
        if ($context->maxDepth <= 0) {
            return [];
        }

        $meta = $this->metadata->getMetadata($object::class);

        // PreSerialize lifecycle hooks
        foreach ($meta->preSerializeMethods as $method) {
            $object->{$method}();
        }

        $result = [];
        $childContext = $context->descend();

        foreach ($meta->properties as $prop) {
            if ($prop->ignored) {
                continue;
            }

            if (!$context->isGroupAllowed($prop->groups)) {
                continue;
            }

            // Per-property maxDepth check
            if ($prop->maxDepth !== null && $context->maxDepth > $prop->maxDepth) {
                continue;
            }

            $value = $this->readProperty($object, $prop);

            if ($value === null && !$context->serializeNulls) {
                continue;
            }

            // Apply serialize transform
            if ($prop->transformSerialize !== null && $value !== null) {
                /** @var callable $fn */
                $fn = $prop->transformSerialize;
                $value = ($fn)($value);
            }

            $result[$prop->serializedName] = $this->normalizeValue($value, $prop, $childContext);
        }

        return $result;
    }

    public function supportsNormalization(object $object): bool
    {
        return true;
    }

    // ── Denormalization (array → object) ───────────────────────

    public function denormalize(array $data, string $class, DeserializationContext $context): object
    {
        $meta = $this->metadata->getMetadata($class);

        // Handle polymorphic discriminator
        if ($meta->isPolymorphic && $meta->discriminator !== null) {
            $disc = $meta->discriminator;
            $typeValue = $data[$disc->field] ?? null;
            if (is_string($typeValue) && isset($disc->map[$typeValue])) {
                /** @var class-string $resolvedClass */
                $resolvedClass = $disc->map[$typeValue];
                $class = $resolvedClass;
                $meta = $this->metadata->getMetadata($class);
            }
        }

        /** @var class-string $class */
        $ref = new ReflectionClass($class);

        // Collect constructor args
        $constructorArgs = [];
        foreach ($meta->constructorParams as $paramName) {
            $propMeta = $meta->getProperty($paramName);
            if ($propMeta === null) {
                continue;
            }

            $serializedKey = $propMeta->serializedName;
            if (!array_key_exists($serializedKey, $data)) {
                if ($propMeta->hasDefault || $propMeta->isNullable) {
                    continue;
                }
                continue;
            }

            $raw = $data[$serializedKey];
            $constructorArgs[$paramName] = $this->denormalizeValue($raw, $propMeta, $context);
        }

        $object = $ref->newInstanceArgs($constructorArgs);

        // Set non-constructor properties
        foreach ($meta->properties as $prop) {
            if ($prop->ignored) {
                continue;
            }

            if (!$context->isGroupAllowed($prop->groups)) {
                continue;
            }

            // Skip if already set via constructor
            if (in_array($prop->name, $meta->constructorParams, true)) {
                continue;
            }

            if (!array_key_exists($prop->serializedName, $data)) {
                continue;
            }

            if ($prop->isReadonly) {
                continue;
            }

            $raw = $data[$prop->serializedName];
            $value = $this->denormalizeValue($raw, $prop, $context);

            // Apply deserialize transform
            if ($prop->transformDeserialize !== null && $value !== null) {
                /** @var callable $fn */
                $fn = $prop->transformDeserialize;
                $value = ($fn)($value);
            }

            $this->writeProperty($object, $prop, $value);
        }

        // PostDeserialize lifecycle hooks
        foreach ($meta->postDeserializeMethods as $method) {
            $object->{$method}();
        }

        return $object;
    }

    public function supportsDenormalization(string $class): bool
    {
        return class_exists($class);
    }

    // ── Value Normalization ────────────────────────────────────

    private function normalizeValue(
        mixed $value,
        PropertyMetadata $prop,
        SerializationContext $context,
    ): mixed {
        if ($value === null) {
            return null;
        }

        // Backed enum
        if ($prop->isEnum && $value instanceof \BackedEnum) {
            return $value->value;
        }

        // DateTime
        if ($prop->isDateTime && $value instanceof \DateTimeInterface) {
            $format = $prop->dateFormat ?? $context->dateFormat;
            return $value->format($format);
        }

        // Nested object
        if ($prop->isObject && is_object($value)) {
            return $this->normalize($value, $context);
        }

        // Collection with typed items
        if ($prop->isCollection && is_array($value)) {
            return array_map(function (mixed $item) use ($context): mixed {
                if (is_object($item)) {
                    return $this->normalize($item, $context);
                }
                return $item;
            }, $value);
        }

        // Array (untyped)
        if (is_array($value)) {
            return array_map(function (mixed $item) use ($context): mixed {
                if (is_object($item)) {
                    if ($item instanceof \BackedEnum) {
                        return $item->value;
                    }
                    if ($item instanceof \DateTimeInterface) {
                        return $item->format($context->dateFormat);
                    }
                    return $this->normalize($item, $context);
                }
                return $item;
            }, $value);
        }

        // Scalar
        return $value;
    }

    // ── Value Denormalization ──────────────────────────────────

    private function denormalizeValue(
        mixed $raw,
        PropertyMetadata $prop,
        DeserializationContext $context,
    ): mixed {
        if ($raw === null) {
            return null;
        }

        // Backed enum
        if ($prop->isEnum && $prop->className !== null) {
            /** @var class-string<\BackedEnum> $enumClass */
            $enumClass = $prop->className;
            return $this->enumNorm->denormalize($raw, $enumClass);
        }

        // DateTime
        if ($prop->isDateTime && $prop->className !== null) {
            $format = $prop->dateFormat ?? $context->dateFormat;
            /** @var class-string<\DateTimeInterface> $dtClass */
            $dtClass = $prop->className;
            return $this->dateTimeNorm->denormalize($raw, $dtClass, $format);
        }

        // Nested object
        if ($prop->isObject && is_array($raw) && $prop->className !== null) {
            /** @var array<string, mixed> $raw */
            /** @var class-string $objClass */
            $objClass = $prop->className;
            return $this->denormalize($raw, $objClass, $context);
        }

        // Typed collection
        if ($prop->isCollection && is_array($raw) && $prop->collectionType !== null) {
            $itemClass = $prop->collectionType;
            return array_map(function (mixed $item) use ($itemClass, $context): mixed {
                if (is_array($item) && class_exists($itemClass)) {
                    /** @var array<string, mixed> $item */
                    /** @var class-string $itemClass */
                    return $this->denormalize($item, $itemClass, $context);
                }
                return $item;
            }, $raw);
        }

        return $raw;
    }

    // ── Property Access ────────────────────────────────────────

    private function readProperty(object $object, PropertyMetadata $prop): mixed
    {
        // Use custom accessor getter if defined
        if ($prop->accessorGetter !== null) {
            return $object->{$prop->accessorGetter}();
        }

        return $object->{$prop->name};
    }

    private function writeProperty(object $object, PropertyMetadata $prop, mixed $value): void
    {
        // Use custom accessor setter if defined
        if ($prop->accessorSetter !== null) {
            $object->{$prop->accessorSetter}($value);
            return;
        }

        $object->{$prop->name} = $value;
    }
}
