<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Metadata;

use MonkeysLegion\Serializer\Attribute\Accessor;
use MonkeysLegion\Serializer\Attribute\DateFormat;
use MonkeysLegion\Serializer\Attribute\Discriminator;
use MonkeysLegion\Serializer\Attribute\Groups;
use MonkeysLegion\Serializer\Attribute\Ignore;
use MonkeysLegion\Serializer\Attribute\MaxDepth;
use MonkeysLegion\Serializer\Attribute\PostDeserialize;
use MonkeysLegion\Serializer\Attribute\PreSerialize;
use MonkeysLegion\Serializer\Attribute\Serializable;
use MonkeysLegion\Serializer\Attribute\SerializedName;
use MonkeysLegion\Serializer\Attribute\Transform;
use MonkeysLegion\Serializer\Attribute\Type;
use MonkeysLegion\Serializer\Attribute\XmlAttribute as XmlAttr;
use MonkeysLegion\Serializer\Attribute\XmlElement;
use MonkeysLegion\Serializer\Attribute\XmlRoot;
use MonkeysLegion\Serializer\Naming\NameConverter;

use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Reads PHP 8.4 reflection + attributes to build ClassMetadata.
 * Caches per-class to avoid repeated reflection.
 */
final class MetadataFactory
{
    /** @var array<class-string, ClassMetadata> */
    private array $cache = [];

    public function __construct(
        private readonly NameConverter $nameConverter,
    ) {}

    /**
     * Get or build metadata for a class.
     *
     * @param class-string $class
     */
    public function getMetadata(string $class): ClassMetadata
    {
        if (isset($this->cache[$class])) {
            return $this->cache[$class];
        }

        $ref = new ReflectionClass($class);
        $metadata = $this->build($ref);
        $this->cache[$class] = $metadata;

        return $metadata;
    }

    /**
     * Clear the metadata cache.
     */
    public function clearCache(): void
    {
        $this->cache = [];
    }

    // ── Internal ───────────────────────────────────────────────

    /**
     * @param ReflectionClass<object> $ref
     */
    private function build(ReflectionClass $ref): ClassMetadata
    {
        // Class-level attributes
        $serializable = $this->readAttribute($ref, Serializable::class);
        $xmlRoot = $this->readAttribute($ref, XmlRoot::class);
        $discriminator = $this->readAttribute($ref, Discriminator::class);

        $defaultGroups = $serializable !== null ? $serializable->groups : [];
        $xmlRootName = $xmlRoot !== null ? $xmlRoot->name : ($serializable !== null ? $serializable->xmlRoot : null);
        $xmlNamespace = $xmlRoot?->namespace;

        // Constructor params
        $constructorParams = [];
        $constructor = $ref->getConstructor();
        if ($constructor !== null) {
            foreach ($constructor->getParameters() as $param) {
                $constructorParams[] = $param->getName();
            }
        }

        // Properties
        $properties = [];
        $propertyMap = [];
        $serializedMap = [];

        foreach ($ref->getProperties(ReflectionProperty::IS_PUBLIC) as $prop) {
            if ($prop->isStatic()) {
                continue;
            }

            $meta = $this->buildPropertyMetadata($prop);
            $properties[] = $meta;
            $propertyMap[$meta->name] = $meta;
            $serializedMap[$meta->serializedName] = $meta;
        }

        // Lifecycle hooks
        $preSerializeMethods = [];
        $postDeserializeMethods = [];

        foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($this->readAttribute($method, PreSerialize::class) !== null) {
                $preSerializeMethods[] = $method->getName();
            }
            if ($this->readAttribute($method, PostDeserialize::class) !== null) {
                $postDeserializeMethods[] = $method->getName();
            }
        }

        return new ClassMetadata(
            className: $ref->getName(),
            properties: $properties,
            xmlRootName: $xmlRootName,
            xmlNamespace: $xmlNamespace,
            groups: $defaultGroups,
            discriminator: $discriminator,
            propertyMap: $propertyMap,
            serializedMap: $serializedMap,
            constructorParams: $constructorParams,
            preSerializeMethods: $preSerializeMethods,
            postDeserializeMethods: $postDeserializeMethods,
        );
    }

    private function buildPropertyMetadata(ReflectionProperty $prop): PropertyMetadata
    {
        $name = $prop->getName();

        // Attributes
        $serializedNameAttr = $this->readAttribute($prop, SerializedName::class);
        $ignoreAttr = $this->readAttribute($prop, Ignore::class);
        $groupsAttr = $this->readAttribute($prop, Groups::class);
        $typeAttr = $this->readAttribute($prop, Type::class);
        $dateFormatAttr = $this->readAttribute($prop, DateFormat::class);
        $xmlAttrAttr = $this->readAttribute($prop, XmlAttr::class);
        $xmlElementAttr = $this->readAttribute($prop, XmlElement::class);
        $maxDepthAttr = $this->readAttribute($prop, MaxDepth::class);
        $accessorAttr = $this->readAttribute($prop, Accessor::class);
        $transformAttr = $this->readAttribute($prop, Transform::class);

        // Determine serialized name
        $serializedName = $serializedNameAttr !== null
            ? $serializedNameAttr->name
            : $this->nameConverter->convert($name);

        // Resolve native type info
        $type = $prop->getType();
        $nativeType = null;
        $className = null;
        $isNullable = false;
        $isEnum = false;
        $isDateTime = false;

        if ($type instanceof ReflectionNamedType) {
            $nativeType = $type->getName();
            $isNullable = $type->allowsNull();

            if (!$type->isBuiltin()) {
                $className = $nativeType;

                if (enum_exists($nativeType)) {
                    $isEnum = true;
                } elseif (is_subclass_of($nativeType, \DateTimeInterface::class)) {
                    $isDateTime = true;
                }
            }
        }

        // Collection type from #[Type]
        $collectionType = null;
        if ($typeAttr !== null) {
            $typeStr = $typeAttr->type;
            // Handle 'list<ClassName>' or 'array<string, ClassName>'
            if (preg_match('/(?:list|array)\s*<\s*(?:[^,]+,\s*)?([^>]+)>/', $typeStr, $m)) {
                $collectionType = trim($m[1]);
            } elseif (class_exists($typeStr) || interface_exists($typeStr)) {
                $collectionType = $typeStr;
            }
        }

        return new PropertyMetadata(
            name: $name,
            serializedName: $serializedName,
            nativeType: $nativeType,
            className: $className,
            collectionType: $collectionType,
            groups: $groupsAttr !== null ? $groupsAttr->groups : [],
            ignored: $ignoreAttr !== null,
            dateFormat: $dateFormatAttr !== null ? $dateFormatAttr->format : null,
            isNullable: $isNullable,
            isReadonly: $prop->isReadOnly(),
            isEnum: $isEnum,
            isDateTime: $isDateTime,
            isXmlAttribute: $xmlAttrAttr !== null,
            xmlElementName: $xmlElementAttr !== null ? $xmlElementAttr->name : null,
            hasDefault: $prop->hasDefaultValue(),
            maxDepth: $maxDepthAttr !== null ? $maxDepthAttr->depth : null,
            accessorGetter: $accessorAttr !== null ? $accessorAttr->getter : null,
            accessorSetter: $accessorAttr !== null ? $accessorAttr->setter : null,
            transformSerialize: $transformAttr !== null ? $transformAttr->serialize : null,
            transformDeserialize: $transformAttr !== null ? $transformAttr->deserialize : null,
            isPublic: $prop->isPublic(),
        );
    }

    /**
     * Read a single attribute from a reflector.
     *
     * @template T of object
     * @param ReflectionClass<object>|ReflectionProperty|ReflectionMethod $ref
     * @param class-string<T>                                             $attributeClass
     * @return T|null
     */
    private function readAttribute(
        ReflectionClass|ReflectionProperty|ReflectionMethod $ref,
        string $attributeClass,
    ): ?object {
        $attrs = $ref->getAttributes($attributeClass);
        if ($attrs === []) {
            return null;
        }

        return $attrs[0]->newInstance();
    }
}
