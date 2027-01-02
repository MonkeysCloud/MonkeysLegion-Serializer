<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Contracts;

/**
 * Encode/decode between associative arrays and formatted strings (JSON, XML, CSV).
 */
interface EncoderInterface
{
    /**
     * Encode an associative array into a formatted string.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $options Encoder-specific options.
     */
    public function encode(array $data, array $options = []): string;

    /**
     * Decode a formatted string into an associative array, or into a list of rows.
     *
     * @return array<array-key, mixed>
     */
    public function decode(string $data): array;

    /**
     * Whether this encoder handles the given format.
     */
    public function supportsFormat(string $format): bool;
}
