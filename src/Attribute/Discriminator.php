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
 * Polymorphic type discriminator for inheritance mapping.
 *
 * ```php
 * #[Discriminator(field: 'type', map: [
 *     'cat' => Cat::class,
 *     'dog' => Dog::class,
 * ])]
 * abstract class Animal {}
 * ```
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Discriminator
{
    /**
     * @param string                $field JSON key holding the type discriminator.
     * @param array<string, string> $map   Value → class-string mapping.
     */
    public function __construct(
        public string $field,
        public array $map,
    ) {}
}
