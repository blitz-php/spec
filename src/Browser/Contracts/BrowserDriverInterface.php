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

namespace BlitzPHP\Spec\Browser\Contracts;

/**
 * Contrat minimal d'un pilote de navigateur pour les tests E2E.
 */
interface BrowserDriverInterface
{
    public function visit(string $url): void;

    public function currentUrl(): string;

    public function title(): string;

    public function html(): string;

    public function text(string $selector = 'body'): string;

    public function value(string $selector): ?string;

    public function attribute(string $selector, string $attribute): ?string;

    public function click(string $selector): void;

    public function type(string $selector, string $value): void;

    public function append(string $selector, string $value): void;

    public function clear(string $selector): void;

    public function select(string $selector, string $value): void;

    public function check(string $selector): void;

    public function uncheck(string $selector): void;

    public function press(string $buttonTextOrSelector): void;

    public function waitFor(string $selector, int $seconds = 5): void;

    public function waitForText(string $text, int $seconds = 5): void;

    public function waitForLocation(string $path, int $seconds = 5): void;

    public function script(string $javascript): mixed;

    public function screenshot(string $path): void;

    public function resize(int $width, int $height): void;

    public function cookie(string $name): ?string;

    public function setCookie(string $name, string $value): void;

    public function deleteCookie(string $name): void;

    public function elementExists(string $selector): bool;

    public function elementVisible(string $selector): bool;

    public function isChecked(string $selector): bool;

    public function quit(): void;
}
