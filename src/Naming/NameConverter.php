<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Naming;

use MonkeysLegion\Serializer\Enum\NamingStrategy;

/**
 * Converts PHP property names to serialized names using a naming strategy.
 * #[SerializedName] overrides always take precedence.
 */
final readonly class NameConverter
{
    public function __construct(
        private NamingStrategy $strategy = NamingStrategy::SnakeCase,
    ) {}

    /**
     * Convert a PHP property name to a serialized key name.
     */
    public function convert(string $name): string
    {
        return match ($this->strategy) {
            NamingStrategy::Identity  => $name,
            NamingStrategy::SnakeCase => $this->toSnakeCase($name),
            NamingStrategy::CamelCase => $this->toCamelCase($name),
            NamingStrategy::KebabCase => $this->toKebabCase($name),
        };
    }

    /**
     * Reverse-convert a serialized key name to a PHP property name.
     */
    public function reverse(string $name): string
    {
        return match ($this->strategy) {
            NamingStrategy::Identity  => $name,
            NamingStrategy::SnakeCase => $this->snakeToCamel($name),
            NamingStrategy::CamelCase => $name,
            NamingStrategy::KebabCase => $this->kebabToCamel($name),
        };
    }

    // ── Internal ───────────────────────────────────────────────

    private function toSnakeCase(string $name): string
    {
        $result = preg_replace('/[A-Z]/', '_$0', $name);
        return strtolower(ltrim($result ?? $name, '_'));
    }

    private function toCamelCase(string $name): string
    {
        // Already camelCase from PHP
        return lcfirst($name);
    }

    private function toKebabCase(string $name): string
    {
        $result = preg_replace('/[A-Z]/', '-$0', $name);
        return strtolower(ltrim($result ?? $name, '-'));
    }

    private function snakeToCamel(string $name): string
    {
        return lcfirst(str_replace('_', '', ucwords($name, '_')));
    }

    private function kebabToCamel(string $name): string
    {
        return lcfirst(str_replace('-', '', ucwords($name, '-')));
    }
}
