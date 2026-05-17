<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Attribute;

use Attribute;

/**
 * Mark a class as serializable.
 *
 * Provides class-level serialization options such as group defaults
 * and XML root element name.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Serializable
{
    /**
     * @param list<string> $groups  Default serialization groups for all properties.
     * @param string|null  $xmlRoot XML root element name override.
     */
    public function __construct(
        public array $groups = [],
        public ?string $xmlRoot = null,
    ) {}
}
