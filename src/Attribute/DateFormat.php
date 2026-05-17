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
 * Custom date format for DateTime serialization.
 *
 * ```php
 * #[DateFormat('Y-m-d')]
 * public DateTimeImmutable $birthDate;
 * ```
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class DateFormat
{
    public function __construct(
        public string $format,
    ) {}
}
