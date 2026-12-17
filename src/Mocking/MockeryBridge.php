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

namespace BlitzPHP\Spec\Mocking;

use Mockery;
use Mockery\LegacyMockInterface;
use Mockery\MockInterface;

/**
 * Passerelle entre Mockery et le cycle de vie des tests Kahlan / BlitzPHP.
 */
final class MockeryBridge
{
    /**
     * Crée un mock Mockery.
     *
     * @return LegacyMockInterface&MockInterface
     */
    public static function mock(mixed ...$args): MockInterface
    {
        return Mockery::mock(...$args);
    }

    /**
     * Crée un spy Mockery.
     *
     * @return LegacyMockInterface&MockInterface
     */
    public static function spy(mixed ...$args): MockInterface
    {
        return Mockery::spy(...$args);
    }

    /**
     * Crée un mock nommé Mockery.
     *
     * @return LegacyMockInterface&MockInterface
     */
    public static function namedMock(mixed ...$args): MockInterface
    {
        return Mockery::namedMock(...$args);
    }

    /**
     * Crée un mock d'overload d'instance Mockery.
     *
     * @return LegacyMockInterface&MockInterface
     */
    public static function overload(mixed ...$args): MockInterface
    {
        return Mockery::mock('overload:' . (string) ($args[0] ?? ''), ...array_slice($args, 1));
    }

    /**
     * Remplace une entrée dans le conteneur de services BlitzPHP si disponible.
     */
    public static function swap(string $service, mixed $instance): mixed
    {
        if (function_exists('service')) {
            $container = service('container');
            if (is_object($container) && method_exists($container, 'set')) {
                $container->set($service, $instance);
            }
        }

        return $instance;
    }

    /**
     * Ferme et vérifie les attentes Mockery à la fin d'un test.
     */
    public static function close(): void
    {
        if (class_exists(Mockery::class)) {
            Mockery::close();
        }
    }
}
