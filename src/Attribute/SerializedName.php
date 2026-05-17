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
 * Override the serialized key name for a property.
 *
 * ```php
 * #[SerializedName('user_name')]
 * public string $userName;
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class SerializedName
{
    public function __construct(
        public string $name,
    ) {}
}
