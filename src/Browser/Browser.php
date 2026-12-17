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

namespace BlitzPHP\Spec\Browser;

use BlitzPHP\Spec\Browser\Contracts\BrowserDriverInterface;

use function Kahlan\expect;

/**
 * Façade fluide de test navigateur réel (style Dusk / Playwright).
 */
class Browser
{
    public function __construct(
        private BrowserDriverInterface $driver,
        private string $baseUrl = '',
    ) {
    }

    public function driver(): BrowserDriverInterface
    {
        return $this->driver;
    }

    public function visit(string $url): static
    {
        $this->driver->visit($this->resolveUrl($url));

        return $this;
    }

    public function click(string $selector): static
    {
        $this->driver->click($selector);

        return $this;
    }

    public function type(string $selector, string $value): static
    {
        $this->driver->type($selector, $value);

        return $this;
    }

    public function append(string $selector, string $value): static
    {
        $this->driver->append($selector, $value);

        return $this;
    }

    public function clear(string $selector): static
    {
        $this->driver->clear($selector);

        return $this;
    }

    public function select(string $selector, string $value): static
    {
        $this->driver->select($selector, $value);

        return $this;
    }

    public function check(string $selector): static
    {
        $this->driver->check($selector);

        return $this;
    }

    public function uncheck(string $selector): static
    {
        $this->driver->uncheck($selector);

        return $this;
    }

    public function press(string $buttonTextOrSelector): static
    {
        $this->driver->press($buttonTextOrSelector);

        return $this;
    }

    public function waitFor(string $selector, int $seconds = 5): static
    {
        $this->driver->waitFor($selector, $seconds);

        return $this;
    }

    public function waitForText(string $text, int $seconds = 5): static
    {
        $this->driver->waitForText($text, $seconds);

        return $this;
    }

    public function waitForLocation(string $path, int $seconds = 5): static
    {
        $this->driver->waitForLocation($path, $seconds);

        return $this;
    }

    public function pause(int $milliseconds): static
    {
        usleep($milliseconds * 1000);

        return $this;
    }

    public function resize(int $width, int $height): static
    {
        $this->driver->resize($width, $height);

        return $this;
    }

    public function screenshot(string $path): static
    {
        $this->driver->screenshot($path);

        return $this;
    }

    public function script(string $javascript): mixed
    {
        return $this->driver->script($javascript);
    }

    // -------------------------------------------------------------------------
    // Assertions
    // -------------------------------------------------------------------------

    public function assertTitle(string $expected): static
    {
        expect($this->driver->title())->toBe($expected);

        return $this;
    }

    public function assertTitleContains(string $needle): static
    {
        expect($this->driver->title())->toContain($needle);

        return $this;
    }

    public function assertUrlIs(string $expected): static
    {
        expect($this->driver->currentUrl())->toBe($this->resolveUrl($expected));

        return $this;
    }

    public function assertPathIs(string $expectedPath): static
    {
        $path = (string) (parse_url($this->driver->currentUrl(), PHP_URL_PATH) ?: '/');
        expect($path)->toBe($expectedPath);

        return $this;
    }

    public function assertPathBeginsWith(string $prefix): static
    {
        $path = (string) (parse_url($this->driver->currentUrl(), PHP_URL_PATH) ?: '/');
        expect(str_starts_with($path, $prefix))->toBe(true);

        return $this;
    }

    public function assertSee(string $text): static
    {
        expect($this->driver->text())->toContain($text);

        return $this;
    }

    public function assertDontSee(string $text): static
    {
        expect($this->driver->text())->not->toContain($text);

        return $this;
    }

    public function assertSeeIn(string $selector, string $text): static
    {
        expect($this->driver->text($selector))->toContain($text);

        return $this;
    }

    public function assertDontSeeIn(string $selector, string $text): static
    {
        expect($this->driver->text($selector))->not->toContain($text);

        return $this;
    }

    public function assertPresent(string $selector): static
    {
        expect($this->driver->elementExists($selector))->toBe(true);

        return $this;
    }

    public function assertMissing(string $selector): static
    {
        expect($this->driver->elementExists($selector))->toBe(false);

        return $this;
    }

    public function assertVisible(string $selector): static
    {
        expect($this->driver->elementVisible($selector))->toBe(true);

        return $this;
    }

    public function assertInputValue(string $selector, string $expected): static
    {
        expect($this->driver->value($selector))->toBe($expected);

        return $this;
    }

    public function assertChecked(string $selector): static
    {
        expect($this->driver->isChecked($selector))->toBe(true);

        return $this;
    }

    public function assertNotChecked(string $selector): static
    {
        expect($this->driver->isChecked($selector))->toBe(false);

        return $this;
    }

    public function quit(): void
    {
        $this->driver->quit();
    }

    private function resolveUrl(string $url): string
    {
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || $url === 'about:blank') {
            return $url;
        }

        if ($this->baseUrl === '') {
            return $url;
        }

        return rtrim($this->baseUrl, '/') . '/' . ltrim($url, '/');
    }
}
