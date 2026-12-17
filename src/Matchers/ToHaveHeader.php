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
 * Vérifie qu'une réponse HTTP possède un en-tête (et éventuellement sa valeur).
 */
class ToHaveHeader
{
    public static function match(mixed $actual, string $name, ?string $expected = null): bool
    {
        if ($actual instanceof TestResponse) {
            $response = $actual->baseResponse();
        } elseif ($actual instanceof ResponseInterface) {
            $response = $actual;
        } else {
            return false;
        }

        if (! $response->hasHeader($name)) {
            return false;
        }

        if ($expected === null) {
            return true;
        }

        return $response->getHeaderLine($name) === $expected;
    }

    public static function description(): string
    {
        return 'have the expected HTTP header.';
    }
}
