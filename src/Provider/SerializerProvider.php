<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Provider;

use MonkeysLegion\Serializer\Contracts\SerializerInterface;
use MonkeysLegion\Serializer\Encoder\CsvEncoder;
use MonkeysLegion\Serializer\Enum\NamingStrategy;
use MonkeysLegion\Serializer\Serializer;

/**
 * Service provider for DI container registration.
 *
 * Reads serializer configuration and wires the Serializer as a singleton.
 */
final class SerializerProvider
{
    /**
     * Register the serializer into the container.
     *
     * @param array<string, mixed> $config Parsed serializer config block.
     */
    public static function register(array $config = []): Serializer
    {
        $strategy = NamingStrategy::tryFrom(is_string($config['naming_strategy'] ?? null) ? $config['naming_strategy'] : 'snake_case')
            ?? NamingStrategy::SnakeCase;

        $jsonConfig = is_array($config['json'] ?? null) ? $config['json'] : [];
        $xmlConfig = is_array($config['xml'] ?? null) ? $config['xml'] : [];

        $csvConfig = is_array($config['csv'] ?? null) ? $config['csv'] : [];

        $prettyPrint = filter_var($jsonConfig['pretty_print'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $xmlRootTag = is_string($xmlConfig['root_tag'] ?? null) ? $xmlConfig['root_tag'] : 'root';

        $delimiter = is_string($csvConfig['delimiter'] ?? null) ? $csvConfig['delimiter'] : ',';

        return new Serializer(
            namingStrategy: $strategy,
            customEncoders: [new CsvEncoder(
                // "\t" in a config file can arrive as two characters.
                delimiter: $delimiter === '\t' ? "\t" : $delimiter,
                bom: filter_var($csvConfig['bom'] ?? false, FILTER_VALIDATE_BOOLEAN),
                escapeFormulas: filter_var($csvConfig['escape_formulas'] ?? false, FILTER_VALIDATE_BOOLEAN),
            )],
            prettyPrint: $prettyPrint,
            xmlRootTag: $xmlRootTag,
        );
    }

    /**
     * Container bindings for auto-wiring.
     *
     * @return array<class-string, callable(): object>
     */
    public static function bindings(): array
    {
        return [
            SerializerInterface::class => static fn(): Serializer => self::register(),
            Serializer::class => static fn(): Serializer => self::register(),
        ];
    }
}
