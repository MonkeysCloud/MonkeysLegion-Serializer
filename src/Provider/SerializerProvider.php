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

        $prettyPrint = filter_var($jsonConfig['pretty_print'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $xmlRootTag = is_string($xmlConfig['root_tag'] ?? null) ? $xmlConfig['root_tag'] : 'root';

        return new Serializer(
            namingStrategy: $strategy,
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
