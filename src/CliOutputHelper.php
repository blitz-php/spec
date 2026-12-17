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

use BlitzPHP\Facades\Fs;

/**
 * Pour tester la sortie de la console.
 */
class CliOutputHelper
{
    protected static string $ou = TEMP_PATH . 'output.test';

    public static function setUpBeforeClass(): void
    {
        if (! is_dir($dirname = pathinfo(static::$ou, PATHINFO_DIRNAME))) {
            mkdir($dirname, 0o777, true);
        }

        // Thanks: https://stackoverflow.com/a/39785995
        stream_filter_register('intercept', StreamInterceptor::class);
        stream_filter_append(\STDOUT, 'intercept');
        stream_filter_append(\STDERR, 'intercept');
    }

    public static function setUp(): void
    {
        ob_start();
        StreamInterceptor::$buffer = '';
        file_put_contents(static::$ou, '', LOCK_EX);
    }

    public static function tearDown(): void
    {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
    }

    public static function tearDownAfterClass(): void
    {
        // Make sure we clean up after ourselves:
        if (is_dir($dirname = pathinfo(static::$ou, PATHINFO_DIRNAME))) {
            Fs::cleanDirectory($dirname);
        }
    }

    public static function buffer(): string
    {
        return StreamInterceptor::$buffer ?: (string) file_get_contents(static::$ou);
    }
}
