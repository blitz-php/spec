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
 * Pilote Chrome/Chromium headless léger basé sur chrome-php/chrome (protocole CDP).
 */
class ChromeDriver implements BrowserDriverInterface
{
    private object $browser;
    private object $page;

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(array $options = [])
    {
        if (! class_exists('HeadlessChromium\\BrowserFactory')) {
            throw new RuntimeException(
                'Le pilote Chrome nécessite le package optionnel "chrome-php/chrome". '
                . 'Installez-le avec : composer require --dev chrome-php/chrome',
            );
        }

        $factoryClass = 'HeadlessChromium\\BrowserFactory';
        $factory      = new $factoryClass($options['binary'] ?? null);

        $browserOptions = array_merge([
            'headless'   => $options['headless'] ?? true,
            'windowSize' => [$options['width'] ?? 1280, $options['height'] ?? 800],
            'noSandbox'  => $options['noSandbox'] ?? true,
        ], $options['browserOptions'] ?? []);

        $this->browser = $factory->createBrowser($browserOptions);
        $this->page    = $this->browser->createPage();
    }

    public function visit(string $url): void
    {
        $this->page->navigate($url)->waitForNavigation();
    }

    public function currentUrl(): string
    {
        return (string) $this->script('window.location.href');
    }

    public function title(): string
    {
        return (string) $this->script('document.title');
    }

    public function html(): string
    {
        return (string) $this->script('document.documentElement.outerHTML');
    }

    public function text(string $selector = 'body'): string
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);

        return (string) $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});return el?el.innerText:'';})()",
        );
    }

    public function value(string $selector): ?string
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);
        $result       = $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});return el?el.value:null;})()",
        );

        return $result === null ? null : (string) $result;
    }

    public function attribute(string $selector, string $attribute): ?string
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);
        $jsonAttr     = json_encode($attribute, JSON_THROW_ON_ERROR);
        $result       = $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});return el?el.getAttribute({$jsonAttr}):null;})()",
        );

        return $result === null ? null : (string) $result;
    }

    public function click(string $selector): void
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);
        $clicked      = $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});if(!el){return false;}el.click();return true;})()",
        );

        if (! $clicked) {
            throw new RuntimeException("Élément introuvable pour click() : {$selector}");
        }
    }

    public function type(string $selector, string $value): void
    {
        $this->clear($selector);
        $this->append($selector, $value);
    }

    public function append(string $selector, string $value): void
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);
        $jsonValue    = json_encode($value, JSON_THROW_ON_ERROR);
        $ok           = $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});if(!el){return false;}el.focus();el.value=String(el.value||'')+{$jsonValue};el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));return true;})()",
        );

        if (! $ok) {
            throw new RuntimeException("Champ introuvable pour type()/append() : {$selector}");
        }
    }

    public function clear(string $selector): void
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);
        $ok           = $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});if(!el){return false;}el.value='';el.dispatchEvent(new Event('input',{bubbles:true}));return true;})()",
        );

        if (! $ok) {
            throw new RuntimeException("Champ introuvable pour clear() : {$selector}");
        }
    }

    public function select(string $selector, string $value): void
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);
        $jsonValue    = json_encode($value, JSON_THROW_ON_ERROR);
        $ok           = $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});if(!el){return false;}el.value={$jsonValue};el.dispatchEvent(new Event('change',{bubbles:true}));return true;})()",
        );

        if (! $ok) {
            throw new RuntimeException("Select introuvable : {$selector}");
        }
    }

    public function check(string $selector): void
    {
        $this->setChecked($selector, true);
    }

    public function uncheck(string $selector): void
    {
        $this->setChecked($selector, false);
    }

    public function press(string $buttonTextOrSelector): void
    {
        $jsonTarget = json_encode($buttonTextOrSelector, JSON_THROW_ON_ERROR);
        $clicked    = $this->script(
            "(function(){var t={$jsonTarget};var el=null;try{el=document.querySelector(t);}catch(e){}if(!el){var btns=document.querySelectorAll('button,input[type=submit],input[type=button]');for(var i=0;i<btns.length;i++){var txt=(btns[i].innerText||btns[i].value||'').trim();if(txt===t||txt.indexOf(t)!==-1){el=btns[i];break;}}}if(!el){return false;}el.click();return true;})()",
        );

        if (! $clicked) {
            throw new RuntimeException("Bouton introuvable pour press() : {$buttonTextOrSelector}");
        }
    }

    public function waitFor(string $selector, int $seconds = 5): void
    {
        $deadline = microtime(true) + $seconds;

        while (microtime(true) < $deadline) {
            if ($this->elementExists($selector)) {
                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException("Timeout ({$seconds}s) en attendant le sélecteur : {$selector}");
    }

    public function waitForText(string $text, int $seconds = 5): void
    {
        $deadline = microtime(true) + $seconds;

        while (microtime(true) < $deadline) {
            if (str_contains($this->text(), $text)) {
                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException("Timeout ({$seconds}s) en attendant le texte : {$text}");
    }

    public function waitForLocation(string $path, int $seconds = 5): void
    {
        $deadline = microtime(true) + $seconds;

        while (microtime(true) < $deadline) {
            $currentPath = (string) (parse_url($this->currentUrl(), PHP_URL_PATH) ?: '/');
            if ($currentPath === $path || $this->currentUrl() === $path) {
                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException("Timeout ({$seconds}s) en attendant la navigation vers : {$path}");
    }

    public function script(string $javascript): mixed
    {
        return $this->page->evaluate($javascript)->getReturnValue();
    }

    public function screenshot(string $path): void
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0o777, true);
        }

        $this->page->screenshot()->saveToFile($path);
    }

    public function resize(int $width, int $height): void
    {
        $this->page->setViewport($width, $height)->await();
    }

    public function cookie(string $name): ?string
    {
        $cookies = $this->page->getCookies();

        foreach ($cookies as $cookie) {
            if (is_object($cookie) && method_exists($cookie, 'getName') && method_exists($cookie, 'getValue') && $cookie->getName() === $name) {
                return (string) $cookie->getValue();
            }
        }

        return null;
    }

    public function setCookie(string $name, string $value): void
    {
        $jsonName  = json_encode($name, JSON_THROW_ON_ERROR);
        $jsonValue = json_encode($value, JSON_THROW_ON_ERROR);
        $this->script("document.cookie = {$jsonName} + '=' + encodeURIComponent({$jsonValue}) + '; path=/';");
    }

    public function deleteCookie(string $name): void
    {
        $jsonName = json_encode($name, JSON_THROW_ON_ERROR);
        $this->script("document.cookie = {$jsonName} + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';");
    }

    public function elementExists(string $selector): bool
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);

        return (bool) $this->script("document.querySelector({$jsonSelector}) !== null");
    }

    public function elementVisible(string $selector): bool
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);

        return (bool) $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});if(!el){return false;}var s=window.getComputedStyle(el);return s.display!=='none'&&s.visibility!=='hidden'&&(el.offsetWidth>0||el.offsetHeight>0);})()",
        );
    }

    public function isChecked(string $selector): bool
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);

        return (bool) $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});return Boolean(el&&el.checked);})()",
        );
    }

    public function quit(): void
    {
        $this->browser->close();
    }

    private function setChecked(string $selector, bool $state): void
    {
        $jsonSelector = json_encode($selector, JSON_THROW_ON_ERROR);
        $stateLiteral = $state ? 'true' : 'false';
        $ok           = $this->script(
            "(function(){var el=document.querySelector({$jsonSelector});if(!el){return false;}el.checked={$stateLiteral};el.dispatchEvent(new Event('change',{bubbles:true}));return true;})()",
        );

        if (! $ok) {
            throw new RuntimeException("Case à cocher introuvable : {$selector}");
        }
    }
}
