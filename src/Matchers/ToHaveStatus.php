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

use BlitzPHP\Spec\Http\TestResponse;
use Psr\Http\Message\ResponseInterface;

/**
 * Vérifie qu'une réponse HTTP possède le code de statut attendu.
 */
class ToHaveStatus
{
    public static function match(mixed $actual, int $expected): bool
    {
        if ($actual instanceof TestResponse) {
            return $actual->status() === $expected;
        }

        if ($actual instanceof ResponseInterface) {
            return $actual->getStatusCode() === $expected;
        }

        return false;
    }

    public static function description(): string
    {
        return 'have the expected HTTP status code.';
    }
}
