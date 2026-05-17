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
 * Hint the deserialization type for collections or polymorphic properties.
 *
 * ```php
 * #[Type(User::class)]
 * public array $users;
 *
 * #[Type('list<OrderItem>')]
 * public array $items;
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Type
{
    public function __construct(
        public string $type,
    ) {}
}
