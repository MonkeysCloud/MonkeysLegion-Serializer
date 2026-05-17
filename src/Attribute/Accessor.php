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
 * Define custom getter/setter method names for accessing property values.
 *
 * Enables serialization of private/protected properties without public access.
 *
 * ```php
 * #[Accessor(getter: 'getEmail', setter: 'setEmail')]
 * private string $email;
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Accessor
{
    public function __construct(
        public ?string $getter = null,
        public ?string $setter = null,
    ) {}
}
