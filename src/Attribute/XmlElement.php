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
 * Override the XML element name for a property.
 *
 * ```php
 * #[XmlElement('item')]
 * public array $items;
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class XmlElement
{
    public function __construct(
        public string $name,
        public ?string $namespace = null,
    ) {}
}
