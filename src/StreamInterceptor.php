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

namespace BlitzPHP\Spec;

use php_user_filter;
use ReturnTypeWillChange;

/**
 * Filtre de flux PHP permettant d'intercepter STDOUT / STDERR dans les tests CLI.
 */
class StreamInterceptor extends php_user_filter
{
    public static string $buffer = '';

    #[ReturnTypeWillChange]
    public function filter($in, $out, &$consumed, $closing): int
    {
        while ($bucket = stream_bucket_make_writeable($in)) {
            static::$buffer .= $bucket->data;
        }

        return PSFS_PASS_ON;
    }
}
