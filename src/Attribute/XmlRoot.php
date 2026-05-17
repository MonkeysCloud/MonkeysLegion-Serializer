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
 * Set the XML root element name for a class.
 *
 * ```php
 * #[XmlRoot('user')]
 * class User { ... }
 * ```
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class XmlRoot
{
    public function __construct(
        public string $name,
        public ?string $namespace = null,
    ) {}
}
