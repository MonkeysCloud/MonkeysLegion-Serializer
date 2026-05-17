<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Metadata;

use MonkeysLegion\Serializer\Attribute\Discriminator;

/**
 * Cached metadata for a serializable class.
 */
final class ClassMetadata
{
    /**
     * Number of serializable properties.
     */
    public int $propertyCount {
        get => count($this->properties);
    }

    /**
     * Whether this class has a polymorphic discriminator.
     */
    public bool $isPolymorphic {
        get => $this->discriminator !== null;
    }

    /**
     * @param class-string                      $className    Fully-qualified class name.
     * @param list<PropertyMetadata>            $properties   Metadata for each property.
     * @param string|null                       $xmlRootName  XML root element name.
     * @param string|null                       $xmlNamespace XML namespace.
     * @param list<string>                      $groups       Default groups from #[Serializable].
     * @param Discriminator|null                $discriminator Polymorphic discriminator config.
     * @param array<string, PropertyMetadata>   $propertyMap  Lookup by PHP property name.
     * @param array<string, PropertyMetadata>   $serializedMap Lookup by serialized name.
     * @param list<string>                      $constructorParams Constructor parameter names.
     * @param list<string>                      $preSerializeMethods  Methods with #[PreSerialize].
     * @param list<string>                      $postDeserializeMethods Methods with #[PostDeserialize].
     */
    public function __construct(
        public readonly string $className,
        public readonly array $properties,
        public readonly ?string $xmlRootName = null,
        public readonly ?string $xmlNamespace = null,
        public readonly array $groups = [],
        public readonly ?Discriminator $discriminator = null,
        public readonly array $propertyMap = [],
        public readonly array $serializedMap = [],
        public readonly array $constructorParams = [],
        public readonly array $preSerializeMethods = [],
        public readonly array $postDeserializeMethods = [],
    ) {}

    /**
     * Get property metadata by PHP property name.
     */
    public function getProperty(string $name): ?PropertyMetadata
    {
        return $this->propertyMap[$name] ?? null;
    }

    /**
     * Get property metadata by serialized key name.
     */
    public function getPropertyBySerialized(string $name): ?PropertyMetadata
    {
        return $this->serializedMap[$name] ?? null;
    }
}
