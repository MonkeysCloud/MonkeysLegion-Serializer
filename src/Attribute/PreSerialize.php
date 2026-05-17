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
 * Run a method on the object before serialization begins.
 *
 * Useful for preparing transient state or computed values before export.
 *
 * ```php
 * #[PreSerialize]
 * public function onSerialize(): void {
 *     $this->cachedTotal = $this->computeTotal();
 * }
 * ```
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class PreSerialize {}
