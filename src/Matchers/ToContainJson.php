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
 * Vérifie qu'une réponse JSON (ou chaîne JSON / tableau) contient un sous-ensemble attendu.
 */
class ToContainJson
{
    /**
     * @param array<int|string, mixed> $subset
     */
    public static function match(mixed $actual, array $subset): bool
    {
        $decoded = self::decode($actual);
        if (! is_array($decoded)) {
            return false;
        }

        return self::arrayContains($decoded, $subset);
    }

    public static function description(): string
    {
        return 'contain the expected JSON subset.';
    }

    /**
     * @return array<int|string, mixed>|null
     */
    private static function decode(mixed $actual): ?array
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

    /**
     * @param array<int|string, mixed> $haystack
     * @param array<int|string, mixed> $needle
     */
    public static function arrayContains(array $haystack, array $needle): bool
    {
        foreach ($needle as $key => $value) {
            if (is_int($key) && ! array_key_exists($key, $haystack)) {
                $found = false;

                foreach ($haystack as $candidate) {
                    if (is_array($value) && is_array($candidate) && self::arrayContains($candidate, $value)) {
                        $found = true;
                        break;
                    }
                    if ($candidate === $value) {
                        $found = true;
                        break;
                    }
                }

                if (! $found) {
                    return false;
                }

                continue;
            }

            if (! array_key_exists($key, $haystack)) {
                return false;
            }

            if (is_array($value)) {
                if (! is_array($haystack[$key]) || ! self::arrayContains($haystack[$key], $value)) {
                    return false;
                }
            } elseif ($haystack[$key] !== $value) {
                return false;
            }
        }

        return true;
    }
}
