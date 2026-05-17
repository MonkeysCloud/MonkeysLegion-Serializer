<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\DTO;

/**
 * Immutable context for deserialization operations.
 */
final class DeserializationContext
{
    /**
     * Whether groups filtering is active.
     */
    public bool $hasGroups {
        get => $this->groups !== [];
    }

    /**
     * @param list<string> $groups       Active deserialization groups (empty = all).
     * @param bool         $ignoreUnknown Silently ignore unknown keys in input data.
     * @param string       $dateFormat   Expected date format for DateTime parsing.
     * @param bool         $strictTypes  Enforce strict type coercion.
     */
    public function __construct(
        public readonly array $groups = [],
        public readonly bool $ignoreUnknown = true,
        public readonly string $dateFormat = \DateTimeInterface::ATOM,
        public readonly bool $strictTypes = false,
    ) {}

    /**
     * Check if a property's groups intersect with the active groups.
     *
     * @param list<string> $propertyGroups
     */
    public function isGroupAllowed(array $propertyGroups): bool
    {
        if (!$this->hasGroups) {
            return true;
        }

        if ($propertyGroups === []) {
            return true;
        }

        return array_intersect($this->groups, $propertyGroups) !== [];
    }
}
