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
 * Include a property only when one of its groups is active.
 *
 * ```php
 * #[Groups(['api', 'admin'])]
 * public string $internalNote;
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Groups
{
    /**
     * @param list<string> $groups
     */
    public function __construct(
        public array $groups,
    ) {}
}
