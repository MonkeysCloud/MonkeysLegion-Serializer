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
 * Run a method on the object after deserialization completes.
 *
 * Useful for computed state initialization or cross-property validation.
 *
 * ```php
 * #[PostDeserialize]
 * public function onDeserialized(): void {
 *     $this->fullName = "{$this->firstName} {$this->lastName}";
 * }
 * ```
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class PostDeserialize {}
