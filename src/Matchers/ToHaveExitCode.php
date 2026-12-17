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

namespace BlitzPHP\Spec\Matchers;

use BlitzPHP\Spec\Console\CommandResult;

/**
 * Vérifie le code de sortie d'un CommandResult ou d'un entier.
 */
class ToHaveExitCode
{
    public static function match(mixed $actual, int $expected): bool
    {
        if ($actual instanceof CommandResult) {
            return $actual->exitCode() === $expected;
        }

        if (is_int($actual)) {
            return $actual === $expected;
        }

        return false;
    }

    public static function description(): string
    {
        return 'have the expected command exit code.';
    }
}
