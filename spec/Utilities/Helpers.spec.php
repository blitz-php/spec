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

use BlitzPHP\Spec\ReflectionHelper;
use BlitzPHP\Spec\Utilities\NativeHeadersStack;

describe('Utilities / ReflectionHelper & NativeHeadersStack', function () {
    it('accède aux méthodes et propriétés privées via ReflectionHelper', function () {
        $target = new class () {
            private string $secret = 'init';

            private function reveal(string $suffix): string
            {
                return $this->secret . '-' . $suffix;
            }
        };

        expect(ReflectionHelper::getPrivateProperty($target, 'secret'))->toBe('init');
        ReflectionHelper::setPrivateProperty($target, 'secret', 'updated');
        expect(ReflectionHelper::getPrivateProperty($target, 'secret'))->toBe('updated');

        $invoker = ReflectionHelper::getPrivateMethodInvoker($target, 'reveal');
        expect($invoker('ok'))->toBe('updated-ok');
    });

    it('gère la pile NativeHeadersStack', function () {
        NativeHeadersStack::reset();
        expect(NativeHeadersStack::$headersSent)->toBe(false);
        expect(NativeHeadersStack::$headers)->toBe([]);

        NativeHeadersStack::push('Content-Type: application/json');
        expect(NativeHeadersStack::has('Content-Type: application/json'))->toBe(true);

        NativeHeadersStack::reset();
        expect(NativeHeadersStack::has('Content-Type: application/json'))->toBe(false);
    });
});
