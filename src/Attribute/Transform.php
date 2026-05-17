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
 * Apply a transform function during serialization/deserialization.
 *
 * ```php
 * #[Transform(serialize: 'strtolower', deserialize: 'strtolower')]
 * public string $email;
 *
 * #[Transform(serialize: [self::class, 'formatPhone'])]
 * public string $phone;
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Transform
{
    /**
     * @param string|null       $serialize   Callable name to apply on serialization.
     * @param string|null       $deserialize Callable name to apply on deserialization.
     * @param list<string>|null $serializeCallable   [class, method] callable for serialization.
     * @param list<string>|null $deserializeCallable [class, method] callable for deserialization.
     */
    public function __construct(
        public ?string $serialize = null,
        public ?string $deserialize = null,
        public ?array $serializeCallable = null,
        public ?array $deserializeCallable = null,
    ) {}
}
