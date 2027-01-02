<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Normalizer;

use MonkeysLegion\Serializer\Exception\DeserializationException;
use MonkeysLegion\Serializer\Metadata\MetadataFactory;
use MonkeysLegion\Serializer\Metadata\PropertyMetadata;

use JsonException;
use ReflectionClass;
use ReflectionEnum;

/**
 * Turns a row of text cells into the types of a class, before the object is made.
 */
final readonly class TextRowConverter
{
    public function __construct(
        private MetadataFactory $metadata,
    ) {}

    /**
     * @param  array<string, string> $row
     * @param  class-string          $class
     * @return array<string, mixed>
     */
    public function convert(array $row, string $class): array
    {
        $meta = $this->metadata->getMetadata($class);

        if ($meta->discriminator !== null) {
            /** @var class-string|null $type */
            $type = $meta->discriminator->map[$row[$meta->discriminator->field] ?? ''] ?? null;
            if ($type !== null) {
                $meta = $this->metadata->getMetadata($type);
            }
        }

        $result = $row;
        foreach ($meta->properties as $prop) {
            $text = $row[$prop->serializedName] ?? null;
            if ($text === null) {
                continue;
            }

            if ($text !== '') {
                $result[$prop->serializedName] = $this->value($text, $prop, $class);
            } elseif ($prop->isNullable) {
                // Also an untyped property: null and '' look the same in a cell.
                $result[$prop->serializedName] = null;
            } elseif (!in_array($prop->nativeType, ['string', 'mixed', null], true)) {
                // An empty cell is "no value", so the class must have a default.
                if (!$this->hasDefault($prop, $meta->className)) {
                    $this->mismatch('', $prop, $class, $prop->nativeType ?? 'mixed');
                }
                unset($result[$prop->serializedName]);
            }
        }

        return $result;
    }

    /**
     * @param class-string $class
     */
    private function value(string $text, PropertyMetadata $prop, string $class): mixed
    {
        if ($prop->isEnum && $prop->className !== null && enum_exists($prop->className)) {
            $backing = (string) new ReflectionEnum($prop->className)->getBackingType();

            return $backing === 'int' ? $this->integer($text) ?? $this->mismatch($text, $prop, $class, 'int') : $text;
        }
        if ($prop->isDateTime || $prop->className === \DateTimeInterface::class) {
            return $text;
        }
        if ($prop->isObject || $prop->isCollection) {
            return $this->json($text) ?? $this->mismatch($text, $prop, $class, 'JSON');
        }

        return match ($prop->nativeType) {
            'int' => $this->integer($text),
            'float' => is_numeric($text) ? (float) $text : null,
            'bool' => filter_var($text, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            'array' => $this->json($text),
            default => $text,
        } ?? $this->mismatch($text, $prop, $class, $prop->nativeType ?? 'mixed');
    }

    /**
     * @param class-string $class
     */
    private function hasDefault(PropertyMetadata $prop, string $class): bool
    {
        foreach (new ReflectionClass($class)->getConstructor()?->getParameters() ?? [] as $param) {
            if ($param->getName() === $prop->name) {
                return $param->isOptional();
            }
        }

        return $prop->hasDefault;
    }

    private function integer(string $text): ?int
    {
        if (preg_match('/^\s*([+-]?)0*(\d+)\s*$/D', $text, $match) !== 1) {
            return null;
        }

        return filter_var($match[1] . $match[2], FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function json(string $text): ?array
    {
        try {
            $value = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($value) ? $value : null;
    }

    /**
     * @param class-string $class
     */
    private function mismatch(string $text, PropertyMetadata $prop, string $class, string $expected): never
    {
        $shown = mb_strimwidth(mb_scrub($text, 'UTF-8'), 0, 40, '…', 'UTF-8');

        throw DeserializationException::typeMismatch($class, $prop->name, $expected, "\"{$shown}\"");
    }
}
