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
 * Exclude a property from serialization and deserialization.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class Ignore {}
