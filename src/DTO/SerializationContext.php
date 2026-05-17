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
 * Immutable context for serialization operations.
 */
final class SerializationContext
{
    /**
     * Whether groups filtering is active.
     */
    public bool $hasGroups {
        get => $this->groups !== [];
    }

    /**
     * @param list<string> $groups       Active serialization groups (empty = all).
     * @param int          $maxDepth     Maximum nesting depth for objects.
     * @param string       $dateFormat   Default date format for DateTime properties.
     * @param bool         $serializeNulls Include null values in output.
     */
    public function __construct(
        public readonly array $groups = [],
        public readonly int $maxDepth = 10,
        public readonly string $dateFormat = \DateTimeInterface::ATOM,
        public readonly bool $serializeNulls = false,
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

    /**
     * Create a child context with decremented depth.
     */
    public function descend(): self
    {
        return new self(
            groups: $this->groups,
            maxDepth: $this->maxDepth - 1,
            dateFormat: $this->dateFormat,
            serializeNulls: $this->serializeNulls,
        );
    }
}
