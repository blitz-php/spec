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
 * Déclare les fichiers de configuration publiables par BlitzPHP Spec.
 */
final class Registrar
{
    /**
     * Retourne les fichiers de configuration publiables via `php klinge config:publish`.
     *
     * @return list<string>
     */
    public static function config(): array
    {
        return ['spec'];
    }
}
