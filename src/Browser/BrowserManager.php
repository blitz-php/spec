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

namespace BlitzPHP\Spec\Browser;

use BlitzPHP\Spec\Browser\Contracts\BrowserDriverInterface;
use BlitzPHP\Spec\Browser\Drivers\ChromeDriver;
use Closure;
use Throwable;

/**
 * Gestionnaire du cycle de vie des tests navigateur (driver, serveur intégré, capture sur échec).
 */
final class BrowserManager
{
    /**
     * Exécute un scénario de test navigateur et libère systématiquement les ressources.
     *
     * @param Closure(Browser): void $callback
     * @param array<string, mixed>   $options  Clés supportées : driver, baseUrl, serve, screenshotOnFailure, headless, width, height
     */
    public static function browse(Closure $callback, array $options = []): void
    {
        $server  = null;
        $baseUrl = (string) ($options['baseUrl'] ?? '');

        if (isset($options['serve']) && is_array($options['serve'])) {
            $serve  = $options['serve'];
            $server = new BuiltInServer(
                (string) ($serve['docroot'] ?? getcwd()),
                (string) ($serve['host'] ?? '127.0.0.1'),
                isset($serve['port']) ? (int) $serve['port'] : null,
                isset($serve['router']) ? (string) $serve['router'] : null,
            );
            $baseUrl = $server->start();
        }

        $driver = isset($options['driver']) && $options['driver'] instanceof BrowserDriverInterface
            ? $options['driver']
            : new ChromeDriver($options);

        $browser = new Browser($driver, $baseUrl);

        try {
            $callback($browser);
        } catch (Throwable $e) {
            if (! empty($options['screenshotOnFailure'])) {
                $path = is_string($options['screenshotOnFailure'])
                    ? $options['screenshotOnFailure']
                    : sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'blitz-spec-failure-' . date('Ymd-His') . '.png';

                try {
                    $browser->screenshot($path);
                } catch (Throwable) {
                    // Ne masque pas l'exception de test initiale.
                }
            }

            throw $e;
        } finally {
            $browser->quit();
            $server?->stop();
        }
    }
}
