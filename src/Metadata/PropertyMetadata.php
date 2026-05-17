<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Metadata;

/**
 * Metadata for a single serializable property.
 */
final class PropertyMetadata
{
    /**
     * Whether the property represents a nested object.
     */
    public bool $isObject {
        get => $this->className !== null && !$this->isEnum && !$this->isDateTime;
    }

    /**
     * Whether the property represents a typed collection.
     */
    public bool $isCollection {
        get => $this->collectionType !== null;
    }

    /**
     * @param string       $name               PHP property name.
     * @param string       $serializedName     Output key name (after naming strategy).
     * @param string|null  $nativeType         PHP native type (string, int, etc.).
     * @param string|null  $className          Class name for object-typed properties.
     * @param string|null  $collectionType     Item class for typed collections (#[Type]).
     * @param list<string> $groups             Serialization groups.
     * @param bool         $ignored            Whether #[Ignore] is present.
     * @param string|null  $dateFormat         Custom date format (#[DateFormat]).
     * @param bool         $isNullable         Whether the property is nullable.
     * @param bool         $isReadonly         Whether the property is readonly.
     * @param bool         $isEnum             Whether the type is a BackedEnum.
     * @param bool         $isDateTime         Whether the type implements DateTimeInterface.
     * @param bool         $isXmlAttribute     Whether to serialize as XML attribute.
     * @param string|null  $xmlElementName     Custom XML element name.
     * @param bool         $hasDefault         Whether the property has a default value.
     * @param int|null     $maxDepth           Per-property max depth (#[MaxDepth]).
     * @param string|null  $accessorGetter     Custom getter method (#[Accessor]).
     * @param string|null  $accessorSetter     Custom setter method (#[Accessor]).
     * @param string|null  $transformSerialize Transform callable for serialization.
     * @param string|null  $transformDeserialize Transform callable for deserialization.
     * @param bool         $isPublic           Whether the property is public.
     */
    public function __construct(
        public readonly string $name,
        public readonly string $serializedName,
        public readonly ?string $nativeType = null,
        public readonly ?string $className = null,
        public readonly ?string $collectionType = null,
        public readonly array $groups = [],
        public readonly bool $ignored = false,
        public readonly ?string $dateFormat = null,
        public readonly bool $isNullable = false,
        public readonly bool $isReadonly = false,
        public readonly bool $isEnum = false,
        public readonly bool $isDateTime = false,
        public readonly bool $isXmlAttribute = false,
        public readonly ?string $xmlElementName = null,
        public readonly bool $hasDefault = false,
        public readonly ?int $maxDepth = null,
        public readonly ?string $accessorGetter = null,
        public readonly ?string $accessorSetter = null,
        public readonly ?string $transformSerialize = null,
        public readonly ?string $transformDeserialize = null,
        public readonly bool $isPublic = true,
    ) {}
}
