<?php

declare(strict_types=1);

/**
 * MonkeysLegion Framework — Serializer Package
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */

namespace MonkeysLegion\Serializer\Cli\Command;

/**
 * CLI command: publishes the serializer.mlc config into the application.
 *
 * Usage: php ml serializer:install
 */
final class SerializerInstallCommand
{
    public const string NAME = 'serializer:install';
    public const string DESCRIPTION = 'Publish the serializer.mlc configuration file';

    /**
     * Execute the install command.
     *
     * @param string $configDir Application config directory path.
     * @return int Exit code (0 = success).
     */
    public function execute(string $configDir): int
    {
        $source = dirname(__DIR__, 3) . '/config/serializer.mlc';
        $target = rtrim($configDir, '/') . '/serializer.mlc';

        if (!is_file($source)) {
            echo "Error: Source config not found at {$source}\n";
            return 1;
        }

        if (is_file($target)) {
            echo "Config already exists at {$target} — skipping.\n";
            return 0;
        }

        $targetDir = dirname($target);
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
            echo "Error: Could not create directory {$targetDir}\n";
            return 1;
        }

        if (!copy($source, $target)) {
            echo "Error: Failed to copy config to {$target}\n";
            return 1;
        }

        echo "Published serializer.mlc to {$target}\n";
        return 0;
    }
}
