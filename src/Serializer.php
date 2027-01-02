<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer;

use MonkeysLegion\Serializer\Contracts\EncoderInterface;
use MonkeysLegion\Serializer\Contracts\SerializerInterface;
use MonkeysLegion\Serializer\DTO\DeserializationContext;
use MonkeysLegion\Serializer\DTO\SerializationContext;
use MonkeysLegion\Serializer\Encoder\CsvEncoder;
use MonkeysLegion\Serializer\Encoder\JsonEncoder;
use MonkeysLegion\Serializer\Encoder\XmlEncoder;
use MonkeysLegion\Serializer\Enum\NamingStrategy;
use MonkeysLegion\Serializer\Exception\DeserializationException;
use MonkeysLegion\Serializer\Metadata\MetadataFactory;
use MonkeysLegion\Serializer\Naming\NameConverter;
use MonkeysLegion\Serializer\Normalizer\CollectionNormalizer;
use MonkeysLegion\Serializer\Normalizer\ObjectNormalizer;
use MonkeysLegion\Serializer\Normalizer\TextRowConverter;

use InvalidArgumentException;

/**
 * Production serializer: object↔JSON/XML/CSV with attribute-driven configuration.
 *
 * Chains normalizers for object→array, then encoders for array→string.
 * Supports PHP 8.4 property hooks, readonly DTOs, backed enums, DateTimeInterface,
 * typed collections, serialization groups, naming strategies, and XML mapping.
 */
final class Serializer implements SerializerInterface
{
    private readonly ObjectNormalizer $objectNormalizer;
    private readonly CollectionNormalizer $collectionNormalizer;
    private readonly MetadataFactory $metadataFactory;
    private readonly TextRowConverter $rowConverter;

    /** @var array<string, EncoderInterface> */
    private array $encoders;

    /**
     * @param NamingStrategy            $namingStrategy Default naming strategy.
     * @param list<EncoderInterface>    $customEncoders Additional custom encoders.
     * @param bool                      $prettyPrint    JSON pretty-print default.
     * @param string                    $xmlRootTag     Default XML root element.
     */
    public function __construct(
        NamingStrategy $namingStrategy = NamingStrategy::SnakeCase,
        array $customEncoders = [],
        bool $prettyPrint = false,
        string $xmlRootTag = 'root',
    ) {
        $nameConverter = new NameConverter($namingStrategy);
        $this->metadataFactory = new MetadataFactory($nameConverter);
        $this->objectNormalizer = new ObjectNormalizer($this->metadataFactory);
        $this->collectionNormalizer = new CollectionNormalizer($this->objectNormalizer);

        $this->rowConverter = new TextRowConverter($this->metadataFactory);

        // Register built-in encoders
        $this->encoders = [];
        $this->registerEncoder(new JsonEncoder(prettyPrint: $prettyPrint));
        $this->registerEncoder(new XmlEncoder(defaultRootTag: $xmlRootTag));
        $this->registerEncoder(new CsvEncoder());

        // Register custom encoders (override built-in if same format)
        foreach ($customEncoders as $encoder) {
            $this->registerEncoder($encoder);
        }
    }

    // ── SerializerInterface ────────────────────────────────────

    public function serialize(
        object $object,
        string $format = 'json',
        ?SerializationContext $context = null,
    ): string {
        $ctx = $context ?? new SerializationContext();
        $normalized = $this->normalize($object, $ctx);
        $encoder = $this->resolveEncoder($format);

        $options = [];
        if ($format === 'xml') {
            $meta = $this->metadataFactory->getMetadata($object::class);
            if ($meta->xmlRootName !== null) {
                $options['root_tag'] = $meta->xmlRootName;
            }
        }

        return $encoder->encode($normalized, $options);
    }

    public function deserialize(
        string $data,
        string $class,
        string $format = 'json',
        ?DeserializationContext $context = null,
    ): object {
        $ctx = $context ?? new DeserializationContext();
        $encoder = $this->resolveEncoder($format);
        $decoded = $encoder->decode($data);

        if ($format === 'csv') {
            $rows = $this->convertRows($decoded, $class);
            if (count($rows) !== 1) {
                throw DeserializationException::invalidData(
                    'expected one CSV row, got ' . count($rows) . '. Use deserializeList() for more',
                );
            }
            $decoded = $rows[0];
        }

        /** @var array<string, mixed> $decoded */
        return $this->denormalize($decoded, $class, $ctx);
    }

    public function normalize(
        object $object,
        ?SerializationContext $context = null,
    ): array {
        $ctx = $context ?? new SerializationContext();
        return $this->objectNormalizer->normalize($object, $ctx);
    }

    public function denormalize(
        array $data,
        string $class,
        ?DeserializationContext $context = null,
    ): object {
        $ctx = $context ?? new DeserializationContext();

        return $this->objectNormalizer->denormalize($data, $class, $ctx); // @phpstan-ignore return.type
    }

    // ── Convenience Methods ────────────────────────────────────

    /**
     * Serialize a list of objects.
     *
     * @param list<object> $objects
     */
    public function serializeList(
        array $objects,
        string $format = 'json',
        ?SerializationContext $context = null,
    ): string {
        $ctx = $context ?? new SerializationContext();
        $normalized = $this->collectionNormalizer->normalizeList($objects, $ctx);
        $encoder = $this->resolveEncoder($format);

        // For lists, encode wraps in a root key for XML
        if ($format === 'xml') {
            return $encoder->encode(['items' => $normalized]);
        }

        if ($format === 'csv') {
            /** @var array<string, mixed> $normalized The CSV encoder also takes a list. */
            return $encoder->encode($normalized);
        }

        // JSON handles arrays natively via json_encode
        return json_encode($normalized, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Deserialize a JSON/XML/CSV string into a list of objects.
     *
     * @template T of object
     * @param class-string<T> $class
     * @return list<T>
     */
    public function deserializeList(
        string $data,
        string $class,
        string $format = 'json',
        ?DeserializationContext $context = null,
    ): array {
        $ctx = $context ?? new DeserializationContext();
        $encoder = $this->resolveEncoder($format);
        $decoded = $encoder->decode($data);

        // For XML, unwrap from root
        if ($format === 'xml' && isset($decoded['items']) && is_array($decoded['items'])) {
            $decoded = $decoded['items'];
        }

        if ($format === 'csv') {
            $decoded = $this->convertRows($decoded, $class);
        }

        /** @var list<object> $result */
        $result = [];
        foreach ($decoded as $item) {
            if (is_array($item)) {
                /** @var array<string, mixed> $typedItem */
                $typedItem = $item;
                $result[] = $this->objectNormalizer->denormalize($typedItem, $class, $ctx);
            }
        }

        return $result; // @phpstan-ignore return.type
    }

    /**
     * Convert an object to JSON string (shorthand).
     */
    public function toJson(object $object, ?SerializationContext $context = null): string
    {
        return $this->serialize($object, 'json', $context);
    }

    /**
     * Convert an object to XML string (shorthand).
     */
    public function toXml(object $object, ?SerializationContext $context = null): string
    {
        return $this->serialize($object, 'xml', $context);
    }

    /**
     * Convert a list of objects to CSV with a header row (shorthand).
     *
     * @param list<object> $objects
     */
    public function toCsv(array $objects, ?SerializationContext $context = null): string
    {
        return $this->serializeList($objects, 'csv', $context);
    }

    /**
     * Create an object from JSON string (shorthand).
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function fromJson(string $json, string $class, ?DeserializationContext $context = null): object
    {
        return $this->deserialize($json, $class, 'json', $context);
    }

    /**
     * Create an object from XML string (shorthand).
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function fromXml(string $xml, string $class, ?DeserializationContext $context = null): object
    {
        return $this->deserialize($xml, $class, 'xml', $context);
    }

    /**
     * Create a list of objects from CSV with a header row (shorthand).
     *
     * @template T of object
     * @param class-string<T> $class
     * @return list<T>
     */
    public function fromCsv(string $csv, string $class, ?DeserializationContext $context = null): array
    {
        return $this->deserializeList($csv, $class, 'csv', $context);
    }

    /**
     * Get the metadata factory (for advanced use).
     */
    public function metadata(): MetadataFactory
    {
        return $this->metadataFactory;
    }

    // ── Factory ────────────────────────────────────────────────

    /**
     * Create a serializer with default settings.
     */
    public static function create(NamingStrategy $strategy = NamingStrategy::SnakeCase): self
    {
        return new self(namingStrategy: $strategy);
    }

    // ── Internal ───────────────────────────────────────────────

    /**
     * Give the text cells of CSV rows the types of the class.
     *
     * @param array<array-key, mixed> $rows
     * @param class-string            $class
     * @return list<array<string, mixed>>
     */
    private function convertRows(array $rows, string $class): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                /** @var array<string, string> $row */
                $result[] = $this->rowConverter->convert($row, $class);
            }
        }

        return $result;
    }

    private function registerEncoder(EncoderInterface $encoder): void
    {
        // Index by format — check json and xml specifically
        foreach (['json', 'xml', 'csv', 'yaml'] as $format) {
            if ($encoder->supportsFormat($format)) {
                $this->encoders[$format] = $encoder;
            }
        }
    }

    private function resolveEncoder(string $format): EncoderInterface
    {
        if (!isset($this->encoders[$format])) {
            throw new InvalidArgumentException("Unsupported format: {$format}. Available: " . implode(', ', array_keys($this->encoders)));
        }

        return $this->encoders[$format];
    }
}
