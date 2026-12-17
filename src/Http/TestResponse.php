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

namespace BlitzPHP\Spec\Http;

use BlitzPHP\Spec\Matchers\ToContainJson;
use BlitzPHP\Spec\Matchers\ToHaveJsonPath;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use stdClass;

use function Kahlan\expect;

/**
 * Enveloppe de réponse HTTP offrant des accesseurs pratiques et des assertions fluides.
 */
class TestResponse
{
    private ?string $cachedContent = null;

    public function __construct(
        private ResponseInterface $response,
    ) {
    }

    public function baseResponse(): ResponseInterface
    {
        return $this->response;
    }

    public function status(): int
    {
        return $this->response->getStatusCode();
    }

    public function content(): string
    {
        if ($this->cachedContent === null) {
            $body = $this->response->getBody();
            if ($body->isSeekable()) {
                $body->rewind();
            }
            $this->cachedContent = (string) $body;
        }

        return $this->cachedContent;
    }

    /**
     * @return array<string, list<string>>
     */
    public function headers(): array
    {
        return $this->response->getHeaders();
    }

    public function header(string $name): string
    {
        return $this->response->getHeaderLine($name);
    }

    public function hasHeader(string $name): bool
    {
        return $this->response->hasHeader($name);
    }

    public function json(?string $key = null): mixed
    {
        $decoded = json_decode($this->content(), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('La réponse ne contient pas un JSON valide : ' . json_last_error_msg());
        }

        if ($key === null) {
            return $decoded;
        }

        if (! is_array($decoded)) {
            return null;
        }

        return ToHaveJsonPath::getByPath($decoded, $key);
    }

    // -------------------------------------------------------------------------
    // Assertions de statut
    // -------------------------------------------------------------------------

    public function assertStatus(int $status): self
    {
        expect($this->status())->toBe($status);

        return $this;
    }

    public function assertOk(): self
    {
        return $this->assertStatus(200);
    }

    public function assertCreated(): self
    {
        return $this->assertStatus(201);
    }

    public function assertAccepted(): self
    {
        return $this->assertStatus(202);
    }

    public function assertNoContent(): self
    {
        return $this->assertStatus(204);
    }

    public function assertBadRequest(): self
    {
        return $this->assertStatus(400);
    }

    public function assertUnauthorized(): self
    {
        return $this->assertStatus(401);
    }

    public function assertForbidden(): self
    {
        return $this->assertStatus(403);
    }

    public function assertNotFound(): self
    {
        return $this->assertStatus(404);
    }

    public function assertUnprocessable(): self
    {
        return $this->assertStatus(422);
    }

    public function assertSuccessful(): self
    {
        $status = $this->status();
        expect($status >= 200 && $status < 300)->toBe(true);

        return $this;
    }

    public function assertClientError(): self
    {
        $status = $this->status();
        expect($status >= 400 && $status < 500)->toBe(true);

        return $this;
    }

    public function assertServerError(): self
    {
        $status = $this->status();
        expect($status >= 500 && $status < 600)->toBe(true);

        return $this;
    }

    public function assertRedirect(?string $uri = null): self
    {
        $status = $this->status();
        expect($status >= 300 && $status < 400)->toBe(true);
        expect($this->hasHeader('Location'))->toBe(true);

        if ($uri !== null) {
            expect($this->header('Location'))->toBe($uri);
        }

        return $this;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function assertRedirectToRoute(string $routeName, array $params = []): self
    {
        if (! function_exists('route')) {
            throw new RuntimeException('Le helper route() de BlitzPHP est requis pour assertRedirectToRoute().');
        }

        return $this->assertRedirect((string) route($routeName, ...$params));
    }

    public function assertDownload(?string $filename = null): self
    {
        expect($this->hasHeader('Content-Disposition'))->toBe(true);
        $disposition = $this->header('Content-Disposition');
        expect($disposition)->toContain('attachment');

        if ($filename !== null) {
            expect($disposition)->toContain($filename);
        }

        return $this;
    }

    // -------------------------------------------------------------------------
    // Assertions d'en-têtes & cookies
    // -------------------------------------------------------------------------

    public function assertHeader(string $name, ?string $value = null): self
    {
        expect($this->hasHeader($name))->toBe(true);

        if ($value !== null) {
            expect($this->header($name))->toBe($value);
        }

        return $this;
    }

    public function assertHeaderMissing(string $name): self
    {
        expect($this->hasHeader($name))->toBe(false);

        return $this;
    }

    public function assertHeaderContains(string $name, string $needle): self
    {
        expect($this->hasHeader($name))->toBe(true);
        expect($this->header($name))->toContain($needle);

        return $this;
    }

    public function assertCookie(string $name, ?string $value = null): self
    {
        $cookies = $this->parseSetCookies();
        expect(array_key_exists($name, $cookies))->toBe(true);

        if ($value !== null) {
            expect($cookies[$name])->toBe($value);
        }

        return $this;
    }

    public function assertCookieMissing(string $name): self
    {
        $cookies = $this->parseSetCookies();
        expect(array_key_exists($name, $cookies))->toBe(false);

        return $this;
    }

    // -------------------------------------------------------------------------
    // Assertions de session & débogage
    // -------------------------------------------------------------------------

    public function assertSessionHas(string $key, mixed $value = null): self
    {
        $session = $this->resolveSession();
        expect($session->has($key))->toBe(true);

        if ($value !== null) {
            expect($session->get($key))->toBe($value);
        }

        return $this;
    }

    public function assertSessionMissing(string $key): self
    {
        $session = $this->resolveSession();
        expect($session->has($key))->toBe(false);

        return $this;
    }

    /**
     * @param list<string>|string $keys
     */
    public function assertSessionHasErrors(array|string $keys = []): self
    {
        $session = $this->resolveSession();
        $errors  = $session->get('errors');
        expect(empty($errors))->toBe(false);

        if (is_string($keys)) {
            $keys = [$keys];
        }

        if ($keys !== []) {
            $errorArray = is_object($errors) && method_exists($errors, 'toArray')
                ? $errors->toArray()
                : (array) $errors;

            foreach ($keys as $key) {
                expect(array_key_exists($key, $errorArray))->toBe(true);
            }
        }

        return $this;
    }

    public function assertSessionHasNoErrors(): self
    {
        $session = $this->resolveSession();
        $errors  = $session->get('errors');
        expect(empty($errors))->toBe(true);

        return $this;
    }

    public function dump(): self
    {
        fwrite(STDOUT, PHP_EOL . $this->content() . PHP_EOL);

        return $this;
    }

    public function dumpHeaders(): self
    {
        fwrite(STDOUT, PHP_EOL . json_encode($this->headers(), JSON_PRETTY_PRINT) . PHP_EOL);

        return $this;
    }

    // -------------------------------------------------------------------------
    // Assertions de contenu texte / HTML
    // -------------------------------------------------------------------------

    public function assertSee(string $value): self
    {
        expect($this->content())->toContain($value);

        return $this;
    }

    public function assertDontSee(string $value): self
    {
        expect($this->content())->not->toContain($value);

        return $this;
    }

    /**
     * @param list<string> $values
     */
    public function assertSeeInOrder(array $values): self
    {
        $content  = $this->content();
        $position = 0;

        foreach ($values as $value) {
            $found = strpos($content, $value, $position);
            expect($found)->not->toBe(false);
            $position = (int) $found + strlen($value);
        }

        return $this;
    }

    public function assertExactContent(string $expected): self
    {
        expect($this->content())->toBe($expected);

        return $this;
    }

    // -------------------------------------------------------------------------
    // Assertions JSON
    // -------------------------------------------------------------------------

    /**
     * @param array<int|string, mixed>|null $subset
     */
    public function assertJson(?array $subset = null): self
    {
        $decoded = $this->json();
        expect(is_array($decoded))->toBe(true);

        if ($subset !== null) {
            expect(ToContainJson::arrayContains($decoded, $subset))->toBe(true);
        }

        return $this;
    }

    /**
     * @param array<int|string, mixed> $expected
     */
    public function assertExactJson(array $expected): self
    {
        $decoded = $this->json();
        expect($decoded)->toBe($expected);

        return $this;
    }

    public function assertJsonPath(string $path, mixed $expected): self
    {
        $decoded  = $this->json();
        $sentinel = new stdClass();
        $actual   = is_array($decoded) ? ToHaveJsonPath::getByPath($decoded, $path, $sentinel) : $sentinel;

        expect($actual)->toBe($expected);

        return $this;
    }

    /**
     * @param array<int|string, mixed> $structure
     */
    public function assertJsonStructure(array $structure, ?array $data = null): self
    {
        $payload = $data ?? $this->json();
        expect(is_array($payload))->toBe(true);

        $this->checkStructure($structure, $payload);

        return $this;
    }

    public function assertJsonCount(int $expected, ?string $key = null): self
    {
        $target = $this->json($key);
        expect(is_array($target))->toBe(true);
        expect(count($target))->toBe($expected);

        return $this;
    }

    /**
     * @param array<int|string, mixed> $data
     */
    public function assertJsonMissing(array $data): self
    {
        $decoded = $this->json();
        expect(is_array($decoded))->toBe(true);
        expect(ToContainJson::arrayContains($decoded, $data))->toBe(false);

        return $this;
    }

    /**
     * @param array<int|string, mixed> $structure
     * @param array<int|string, mixed> $payload
     */
    private function checkStructure(array $structure, array $payload): void
    {
        foreach ($structure as $key => $value) {
            if (is_array($value) && $key === '*') {
                foreach ($payload as $item) {
                    expect(is_array($item))->toBe(true);
                    $this->checkStructure($value, $item);
                }
            } elseif (is_array($value)) {
                expect(array_key_exists($key, $payload))->toBe(true);
                expect(is_array($payload[$key]))->toBe(true);
                $this->checkStructure($value, $payload[$key]);
            } else {
                expect(array_key_exists((string) $value, $payload))->toBe(true);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function parseSetCookies(): array
    {
        $cookies = [];

        foreach ($this->response->getHeader('Set-Cookie') as $line) {
            $parts = explode(';', $line);
            $pair  = explode('=', trim($parts[0]), 2);
            if (count($pair) === 2) {
                $cookies[urldecode(trim($pair[0]))] = urldecode(trim($pair[1]));
            }
        }

        return $cookies;
    }

    private function resolveSession(): object
    {
        if (! function_exists('service')) {
            throw new RuntimeException('Le conteneur de services BlitzPHP est requis pour les assertions de session.');
        }

        $session = service('session');
        if (! is_object($session) || ! method_exists($session, 'has') || ! method_exists($session, 'get')) {
            throw new RuntimeException('Service de session indisponible.');
        }

        return $session;
    }
}
