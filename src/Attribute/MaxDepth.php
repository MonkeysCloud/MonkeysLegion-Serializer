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
 * Limit the maximum serialization depth for a nested property.
 *
 * When depth is reached, nested objects serialize as `null` instead of recursing.
 *
 * ```php
 * #[MaxDepth(2)]
 * public ?Order $latestOrder;
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class MaxDepth
{
    public function __construct(
        public int $depth,
    ) {}
}
