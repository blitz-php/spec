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

namespace BlitzPHP\Spec\Browser\Drivers;

use BlitzPHP\Spec\Browser\Contracts\BrowserDriverInterface;
use RuntimeException;

/**
 * Pilote de navigateur simulé en mémoire (utile pour les tests unitaires sans Chrome).
 */
class FakeDriver implements BrowserDriverInterface
{
    private string $url       = 'about:blank';
    private string $pageTitle = '';
    private string $content   = '';

    /**
     * @var array<string, string>
     */
    private array $texts = [];

    /**
     * @var array<string, string>
     */
    private array $inputs = [];

    /**
     * @var array<string, array<string, string>>
     */
    private array $attributes = [];

    /**
     * @var array<string, bool>
     */
    private array $checked = [];

    /**
     * @var array<string, bool>
     */
    private array $visible = [];

    /**
     * @var array<string, string>
     */
    private array $cookies = [];

    /**
     * @var list<string>
     */
    private array $history = [];

    public bool $closed = false;

    /**
     * @var array{width: int, height: int}
     */
    public array $viewport = ['width' => 1280, 'height' => 800];

    /**
     * @var array<string, callable>
     */
    private array $routes = [];

    public function registerPage(string $url, string $html, string $title = ''): static
    {
        $this->routes[$url] = static fn (): array => ['html' => $html, 'title' => $title];

        return $this;
    }

    public function setElement(
        string $selector,
        string $text = '',
        ?string $value = null,
        bool $visible = true,
        bool $checked = false,
    ): static {
        $this->texts[$selector]   = $text;
        $this->visible[$selector] = $visible;
        $this->checked[$selector] = $checked;

        if ($value !== null) {
            $this->inputs[$selector] = $value;
        }

        return $this;
    }

    public function visit(string $url): void
    {
        $this->url       = $url;
        $this->history[] = $url;

        if (isset($this->routes[$url])) {
            $page            = ($this->routes[$url])();
            $this->content   = (string) ($page['html'] ?? '');
            $this->pageTitle = (string) ($page['title'] ?? '');
        }
    }

    public function currentUrl(): string
    {
        return $this->url;
    }

    public function title(): string
    {
        return $this->pageTitle;
    }

    public function html(): string
    {
        return $this->content;
    }

    public function text(string $selector = 'body'): string
    {
        if (isset($this->texts[$selector])) {
            return $this->texts[$selector];
        }

        if ($selector === 'body') {
            return trim(strip_tags($this->content));
        }

        return '';
    }

    public function value(string $selector): ?string
    {
        return $this->inputs[$selector] ?? null;
    }

    public function attribute(string $selector, string $attribute): ?string
    {
        return $this->attributes[$selector][$attribute] ?? null;
    }

    public function click(string $selector): void
    {
        $this->history[] = "click:{$selector}";
    }

    public function type(string $selector, string $value): void
    {
        $this->inputs[$selector] = $value;
    }

    public function append(string $selector, string $value): void
    {
        $this->inputs[$selector] = ($this->inputs[$selector] ?? '') . $value;
    }

    public function clear(string $selector): void
    {
        $this->inputs[$selector] = '';
    }

    public function select(string $selector, string $value): void
    {
        $this->inputs[$selector] = $value;
    }

    public function check(string $selector): void
    {
        $this->checked[$selector] = true;
    }

    public function uncheck(string $selector): void
    {
        $this->checked[$selector] = false;
    }

    public function press(string $buttonTextOrSelector): void
    {
        $this->history[] = "press:{$buttonTextOrSelector}";
    }

    public function waitFor(string $selector, int $seconds = 5): void
    {
        if (! $this->elementExists($selector)) {
            throw new RuntimeException("Élément introuvable : {$selector}");
        }
    }

    public function waitForText(string $text, int $seconds = 5): void
    {
        if (! str_contains($this->text(), $text)) {
            throw new RuntimeException("Texte introuvable : {$text}");
        }
    }

    public function waitForLocation(string $path, int $seconds = 5): void
    {
        $currentPath = (string) (parse_url($this->url, PHP_URL_PATH) ?: '/');
        if ($currentPath !== $path && $this->url !== $path) {
            throw new RuntimeException("URL actuelle ({$this->url}) différente de {$path}");
        }
    }

    public function script(string $javascript): mixed
    {
        return $javascript;
    }

    public function screenshot(string $path): void
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0o777, true);
        }

        file_put_contents($path, 'fake-screenshot');
    }

    public function resize(int $width, int $height): void
    {
        $this->viewport = ['width' => $width, 'height' => $height];
    }

    public function cookie(string $name): ?string
    {
        return $this->cookies[$name] ?? null;
    }

    public function setCookie(string $name, string $value): void
    {
        $this->cookies[$name] = $value;
    }

    public function deleteCookie(string $name): void
    {
        unset($this->cookies[$name]);
    }

    public function elementExists(string $selector): bool
    {
        return array_key_exists($selector, $this->texts)
            || array_key_exists($selector, $this->inputs)
            || array_key_exists($selector, $this->visible);
    }

    public function elementVisible(string $selector): bool
    {
        return $this->visible[$selector] ?? false;
    }

    public function isChecked(string $selector): bool
    {
        return $this->checked[$selector] ?? false;
    }

    public function quit(): void
    {
        $this->closed = true;
    }

    /**
     * @return list<string>
     */
    public function history(): array
    {
        return $this->history;
    }
}
