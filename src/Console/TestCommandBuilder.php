<?php

declare(strict_types=1);

/**
 * This file is part of Blitz PHP framework - Spec.
 *
 * (c) 2026 Dimitri Sitchet Tomkeu <devcode.dst@gmail.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace BlitzPHP\Spec\Console;

use BlitzPHP\Spec\Config\SpecConfig;

/**
 * Construit la ligne de commande et résout les suites pour le binaire `spec`.
 */
final class TestCommandBuilder
{
    /**
     * Construit la ligne de commande complète avec échappement strict des arguments.
     *
     * @param array<string, mixed> $options
     * @param array<string, mixed> $config
     */
    public static function build(string $phpBinary, string $binary, array $options, string $root, array $config = []): string
    {
        $parts = [
            escapeshellarg($phpBinary),
            escapeshellarg($binary),
        ];

        $path      = $options['path'] ?? null;
        $testsuite = $options['testsuite'] ?? null;

        if (is_string($path) && trim($path) !== '') {
            $parts[] = escapeshellarg('--spec=' . SpecConfig::resolvePath($root, trim($path)));
        } elseif (is_string($testsuite) && trim($testsuite) !== '') {
            $parts[] = escapeshellarg('--spec=' . self::resolveTestsuitePath($root, trim($testsuite), $config));
        }

        $filter = $options['filter'] ?? null;
        if (is_string($filter) && trim($filter) !== '') {
            $parts[] = escapeshellarg('--grep=' . trim($filter));
        }

        $coverage = $options['coverage'] ?? null;
        if ($coverage !== null && $coverage !== false) {
            $level   = is_numeric($coverage) ? (string) $coverage : '3';
            $parts[] = escapeshellarg('--coverage=' . $level);
        }

        $clover = $options['clover'] ?? null;
        if (is_string($clover) && trim($clover) !== '') {
            $parts[] = escapeshellarg('--clover=' . trim($clover));
        }

        if (! empty($options['stop-on-failure'])) {
            $parts[] = '--ff=1';
        }

        $reporter = $options['reporter'] ?? null;
        if (is_string($reporter) && trim($reporter) !== '') {
            $parts[] = escapeshellarg('--reporter=' . trim($reporter));
        }

        if (! empty($options['no-colors'])) {
            $parts[] = '--no-colors';
        }

        if (! empty($options['no-header'])) {
            $parts[] = '--no-header';
        }

        return implode(' ', $parts);
    }

    /**
     * Résout le chemin absolu d'une suite déclarée dans la configuration (insensible à la casse).
     *
     * @param array<string, mixed> $config
     */
    public static function resolveTestsuitePath(string $root, string $suite, array $config = []): string
    {
        $suites = $config['suites'] ?? [];
        if (is_array($suites)) {
            $needle = strtolower($suite);

            foreach ($suites as $name => $target) {
                if (is_string($name) && strtolower($name) === $needle && is_string($target) && trim($target) !== '') {
                    return SpecConfig::resolvePath($root, trim($target));
                }
            }
        }

        return SpecConfig::resolvePath($root, 'spec' . DIRECTORY_SEPARATOR . trim($suite, '\\/'));
    }
}
