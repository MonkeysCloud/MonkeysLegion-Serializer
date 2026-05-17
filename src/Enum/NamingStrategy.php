<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Enum;

/**
 * Naming strategy for property name conversion.
 */
enum NamingStrategy: string
{
    case Identity  = 'identity';
    case SnakeCase = 'snake_case';
    case CamelCase = 'camelCase';
    case KebabCase = 'kebab-case';
}
