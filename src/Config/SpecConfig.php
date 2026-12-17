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

namespace BlitzPHP\Spec\Config;

/**
 * Charge et résout la configuration de BlitzPHP Spec sans dépendre du framework.
 */
final class SpecConfig
{
    /**
     * Charge la configuration fusionnée depuis `app/Config/spec.php` et les valeurs par défaut.
     *
     * @return array<string, mixed>
     */
    public static function load(string $root): array
    {
        $cleanRoot = self::normalizeRoot($root);
        $defaults  = self::defaults($cleanRoot);

        $configFile = $cleanRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'spec.php';
        if (! is_file($configFile)) {
            return $defaults;
        }

        $loaded = require $configFile;
        if (! is_array($loaded)) {
            return $defaults;
        }

        return array_replace($defaults, $loaded);
    }

    /**
     * Résout un chemin relatif par rapport à la racine du projet ou conserve un chemin absolu.
     */
    public static function resolvePath(string $root, string $path): string
    {
        $cleanRoot = self::normalizeRoot($root);
        $trimmed   = trim($path);

        if ($trimmed === '') {
            return $cleanRoot;
        }

        if (self::isAbsolutePath($trimmed)) {
            return $trimmed;
        }

        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $trimmed);
        $normalized = ltrim($normalized, DIRECTORY_SEPARATOR);

        return $cleanRoot . DIRECTORY_SEPARATOR . $normalized;
    }

    /**
     * Valeurs par défaut de la configuration.
     *
     * @return array<string, mixed>
     */
    private static function defaults(string $cleanRoot): array
    {
        $srcDirs = [];

        foreach (['src', 'app'] as $candidate) {
            if (is_dir($cleanRoot . DIRECTORY_SEPARATOR . $candidate)) {
                $srcDirs[] = $candidate;
            }
        }

        return [
            'paths'     => ['spec'],
            'src'       => $srcDirs,
            'bootstrap' => 'spec/bootstrap.php',
            'suites'    => [
                'unit'    => 'spec/Unit',
                'feature' => 'spec/Feature',
            ],
            'reporter'  => 'dot',
            'fail_fast' => true,
            'build'     => null,
        ];
    }

    private static function normalizeRoot(string $root): string
    {
        $trimmed = rtrim($root, '\\/ ');

        return $trimmed !== '' ? $trimmed : DIRECTORY_SEPARATOR;
    }

    private static function isAbsolutePath(string $path): bool
    {
        if (str_starts_with($path, '/') || str_starts_with($path, '\\')) {
            return true;
        }

        return preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }
}
