<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Encoder;

use MonkeysLegion\Serializer\Contracts\EncoderInterface;

/**
 * JSON encoder/decoder with configurable options.
 */
final readonly class JsonEncoder implements EncoderInterface
{
    private const int DEFAULT_DEPTH = 512;

    public function __construct(
        private bool $prettyPrint = false,
        private int $encodeFlags = 0,
    ) {}

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $options
     */
    public function encode(array $data, array $options = []): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

        $pretty = (bool) ($options['pretty_print'] ?? $this->prettyPrint);
        if ($pretty) {
            $flags |= JSON_PRETTY_PRINT;
        }

        $extraFlags = is_int($options['flags'] ?? null) ? $options['flags'] : $this->encodeFlags;
        $flags |= $extraFlags;

        $result = json_encode($data, $flags, self::DEFAULT_DEPTH);
        if ($result === false) {
            throw new \RuntimeException('JSON encoding failed: ' . json_last_error_msg());
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function decode(string $data): array
    {
        /** @var array<string, mixed> */
        return json_decode($data, true, self::DEFAULT_DEPTH, JSON_THROW_ON_ERROR);
    }

    public function supportsFormat(string $format): bool
    {
        return $format === 'json';
    }
}
