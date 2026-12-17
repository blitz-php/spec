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
 * Vérifie qu'une réponse HTTP est une redirection (optionnellement vers une URI cible).
 */
class ToRedirectTo
{
    public static function match(mixed $actual, ?string $uri = null): bool
    {
        if ($actual instanceof TestResponse) {
            $response = $actual->baseResponse();
        } elseif ($actual instanceof ResponseInterface) {
            $response = $actual;
        } else {
            return false;
        }

        $status = $response->getStatusCode();
        if ($status < 300 || $status >= 400 || ! $response->hasHeader('Location')) {
            return false;
        }

        if ($uri === null) {
            return true;
        }

        return $response->getHeaderLine('Location') === $uri;
    }

    public static function description(): string
    {
        return 'be an HTTP redirect to the expected location.';
    }
}
