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
 * Serialize a property as an XML attribute instead of a child element.
 *
 * ```php
 * #[XmlAttribute('id')]
 * public int $id;
 * // <user id="42">...</user>
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class XmlAttribute
{
    public function __construct(
        public ?string $name = null,
    ) {}
}
