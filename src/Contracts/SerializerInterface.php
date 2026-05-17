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
use MonkeysLegion\Serializer\DTO\SerializationContext;

/**
 * Core serializer contract: object↔string conversion.
 */
interface SerializerInterface
{
    /**
     * Serialize an object to a formatted string (JSON, XML, etc.).
     */
    public function serialize(
        object $object,
        string $format = 'json',
        ?SerializationContext $context = null,
    ): string;

    /**
     * Deserialize a formatted string into an object.
     *
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function deserialize(
        string $data,
        string $class,
        string $format = 'json',
        ?DeserializationContext $context = null,
    ): object;

    /**
     * Normalize an object into an associative array.
     *
     * @return array<string, mixed>
     */
    public function normalize(
        object $object,
        ?SerializationContext $context = null,
    ): array;

    /**
     * Denormalize an associative array into an object.
     *
     * @template T of object
     * @param array<string, mixed> $data
     * @param class-string<T>      $class
     * @return T
     */
    public function denormalize(
        array $data,
        string $class,
        ?DeserializationContext $context = null,
    ): object;
}
