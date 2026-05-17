<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Exception;

use RuntimeException;

/**
 * Base exception for all serializer errors.
 */
class SerializerException extends RuntimeException
{
    /**
     * Create from a context message and previous exception.
     */
    public static function wrap(string $message, ?\Throwable $previous = null): self
    {
        return new self($message, 0, $previous);
    }
}
