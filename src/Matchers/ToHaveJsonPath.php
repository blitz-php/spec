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
use stdClass;

/**
 * Vérifie qu'une charge JSON contient une valeur précise à un chemin dot-notation.
 */
class ToHaveJsonPath
{
    public static function match(mixed $actual, string $path, mixed $expected): bool
    {
        $data = self::extractData($actual);
        if (! is_array($data)) {
            return false;
        }

        $sentinel = new stdClass();
        $value    = self::getByPath($data, $path, $sentinel);

        if ($value === $sentinel) {
            return false;
        }

        return $value === $expected;
    }

    public static function description(): string
    {
        return 'have the expected value at JSON path.';
    }

    /**
     * @param array<int|string, mixed> $data
     */
    public static function getByPath(array $data, string $path, mixed $default = null): mixed
    {
        if ($path === '') {
            return $data;
        }

        $current = $data;

        foreach (explode('.', $path) as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return $default;
            }

            $current = $current[$segment];
        }

        return $current;
    }

    /**
     * @return array<int|string, mixed>|null
     */
    private static function extractData(mixed $actual): ?array
    {
        if ($actual instanceof TestResponse) {
            $data = $actual->json();

            return is_array($data) ? $data : null;
        }

        if ($actual instanceof ResponseInterface) {
            $raw = (string) $actual->getBody();
        } elseif (is_string($actual)) {
            $raw = $actual;
        } elseif (is_array($actual)) {
            return $actual;
        } else {
            return null;
        }

        $decoded = json_decode($raw, true);

        return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : null;
    }
}
