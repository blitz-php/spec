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
 * Vérifie que la valeur ou réponse HTTP contient du JSON valide.
 */
class ToBeJson
{
    public static function match(mixed $actual): bool
    {
        if ($actual instanceof TestResponse) {
            $body = $actual->content();
        } elseif ($actual instanceof ResponseInterface) {
            $body = (string) $actual->getBody();
        } elseif (is_string($actual)) {
            $body = $actual;
        } else {
            return false;
        }

        $body = trim($body);
        if ($body === '') {
            return false;
        }

        if (function_exists('json_validate')) {
            return json_validate($body);
        }

        json_decode($body, true);

        return json_last_error() === JSON_ERROR_NONE;
    }

    public static function description(): string
    {
        return 'contain valid JSON.';
    }
}
