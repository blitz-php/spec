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

use BlitzPHP\Spec\Utilities\NativeHeadersStack;
use Closure;
use GuzzleHttp\Psr7\ServerRequest;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

/**
 * Client de test HTTP fonctionnel exécutant des requêtes en mémoire
 * contre un Dispatcher BlitzPHP, un RequestHandler PSR-15 ou une Closure.
 */
class HttpTestClient
{
    /**
     * @var array<string, string>
     */
    private array $defaultHeaders = [];

    /**
     * @var array<string, string>
     */
    private array $defaultCookies = [];

    /**
     * @var array<string, mixed>
     */
    private array $defaultServer = [];

    /**
     * @var array<string, mixed>
     */
    private array $sessionData = [];

    /**
     * @var array<string, mixed>
     */
    private array $defaultQuery = [];

    private mixed $routes               = null;
    private bool $followRedirects       = false;
    private int $maxRedirects           = 5;
    private ?object $authenticatedUser  = null;
    private ?string $authenticatedGuard = null;
    private array|bool|null $withoutMws = null;

    public function __construct(
        private mixed $handler = null,
    ) {
    }

    public function withHeader(string $name, string $value): static
    {
        $clone                        = clone $this;
        $clone->defaultHeaders[$name] = $value;

        return $clone;
    }

    /**
     * @param array<string, string> $headers
     */
    public function withHeaders(array $headers): static
    {
        $clone                 = clone $this;
        $clone->defaultHeaders = array_merge($clone->defaultHeaders, $headers);

        return $clone;
    }

    public function withToken(string $token, string $type = 'Bearer'): static
    {
        return $this->withHeader('Authorization', $type . ' ' . $token);
    }

    public function withBasicAuth(string $username, string $password): static
    {
        return $this->withToken(base64_encode($username . ':' . $password), 'Basic');
    }

    public function withCookie(string $name, string $value): static
    {
        $clone                        = clone $this;
        $clone->defaultCookies[$name] = $value;

        return $clone;
    }

    /**
     * @param array<string, string> $cookies
     */
    public function withCookies(array $cookies): static
    {
        $clone                 = clone $this;
        $clone->defaultCookies = array_merge($clone->defaultCookies, $cookies);

        return $clone;
    }

    /**
     * @param array<string, mixed> $server
     */
    public function withServer(array $server): static
    {
        $clone                = clone $this;
        $clone->defaultServer = array_merge($clone->defaultServer, $server);

        return $clone;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function withSession(array $data): static
    {
        $clone              = clone $this;
        $clone->sessionData = array_merge($clone->sessionData, $data);

        return $clone;
    }

    public function withRoutes(mixed $routes): static
    {
        $clone         = clone $this;
        $clone->routes = $routes;

        return $clone;
    }

    /**
     * @param array<string, mixed> $query
     */
    public function withQuery(array $query): static
    {
        $clone               = clone $this;
        $clone->defaultQuery = array_merge($clone->defaultQuery, $query);

        return $clone;
    }

    public function flushHeaders(): static
    {
        $clone                 = clone $this;
        $clone->defaultHeaders = [];

        return $clone;
    }

    /**
     * Authentifie un utilisateur pour la requête (façon Laravel / Schild).
     */
    public function actingAs(object $user, ?string $guard = null): static
    {
        $clone                     = clone $this;
        $clone->authenticatedUser  = $user;
        $clone->authenticatedGuard = $guard;

        return $clone;
    }

    /**
     * Désactive tout ou partie des middlewares pour les requêtes suivantes.
     *
     * @param list<string>|string|null $middleware
     */
    public function withoutMiddleware(array|string|null $middleware = null): static
    {
        $clone             = clone $this;
        $clone->withoutMws = $middleware === null ? true : (array) $middleware;

        return $clone;
    }

    public function asJson(): static
    {
        return $this->withHeaders([
            'Accept'       => 'application/json',
            'Content-Type' => 'application/json',
        ]);
    }

    public function asAjax(): static
    {
        return $this->withHeader('X-Requested-With', 'XMLHttpRequest');
    }

    public function from(string $url): static
    {
        return $this->withHeader('Referer', $url);
    }

    public function followingRedirects(int $max = 5): static
    {
        $clone                  = clone $this;
        $clone->followRedirects = true;
        $clone->maxRedirects    = $max;

        return $clone;
    }

    // -------------------------------------------------------------------------
    // Verbes HTTP
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed>  $query
     * @param array<string, string> $headers
     */
    public function get(string $uri, array $query = [], array $headers = []): TestResponse
    {
        if ($query !== []) {
            $separator = str_contains($uri, '?') ? '&' : '?';
            $uri .= $separator . http_build_query($query);
        }

        return $this->call('GET', $uri, [], $headers);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     * @param array<string, mixed>  $files
     */
    public function post(string $uri, array $data = [], array $headers = [], array $files = []): TestResponse
    {
        return $this->call('POST', $uri, $data, $headers, [], $files);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     * @param array<string, mixed>  $files
     */
    public function put(string $uri, array $data = [], array $headers = [], array $files = []): TestResponse
    {
        return $this->call('PUT', $uri, $data, $headers, [], $files);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     * @param array<string, mixed>  $files
     */
    public function patch(string $uri, array $data = [], array $headers = [], array $files = []): TestResponse
    {
        return $this->call('PATCH', $uri, $data, $headers, [], $files);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    public function delete(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->call('DELETE', $uri, $data, $headers);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    public function options(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->call('OPTIONS', $uri, $data, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public function head(string $uri, array $headers = []): TestResponse
    {
        return $this->call('HEAD', $uri, [], $headers);
    }

    /**
     * @param array<string, mixed>  $query
     * @param array<string, string> $headers
     */
    public function getJson(string $uri, array $query = [], array $headers = []): TestResponse
    {
        return $this->asJson()->get($uri, $query, $headers);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    public function postJson(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->jsonCall('POST', $uri, $data, $headers);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    public function putJson(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->jsonCall('PUT', $uri, $data, $headers);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    public function patchJson(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->jsonCall('PATCH', $uri, $data, $headers);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    public function deleteJson(string $uri, array $data = [], array $headers = []): TestResponse
    {
        return $this->jsonCall('DELETE', $uri, $data, $headers);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     */
    public function jsonCall(string $method, string $uri, array $data = [], array $headers = []): TestResponse
    {
        $raw = $data === [] ? '' : (string) json_encode($data, JSON_THROW_ON_ERROR);

        return $this->asJson()->call($method, $uri, $data, $headers, [], [], $raw);
    }

    /**
     * Exécute une requête HTTP complète et retourne un TestResponse.
     *
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     * @param array<string, string> $cookies
     * @param array<string, mixed>  $files
     */
    public function call(
        string $method,
        string $uri,
        array $data = [],
        array $headers = [],
        array $cookies = [],
        array $files = [],
        ?string $rawBody = null,
    ): TestResponse {
        $method      = strtoupper($method);
        $allHeaders  = array_merge($this->defaultHeaders, $headers);
        $allCookies  = array_merge($this->defaultCookies, $cookies);
        $testHandler = $this->resolveHandler();

        $previousCli = function_exists('is_cli') ? is_cli() : null;
        if (function_exists('is_cli')) {
            is_cli(false);
        }
        NativeHeadersStack::reset();

        if ($this->sessionData !== [] && function_exists('service')) {
            $session = service('session');
            if (is_object($session) && method_exists($session, 'set')) {
                foreach ($this->sessionData as $key => $value) {
                    $session->set($key, $value);
                }
            }
        }

        if ($this->authenticatedUser !== null) {
            if (function_exists('auth')) {
                $authenticator = auth($this->authenticatedGuard);
                if (is_object($authenticator) && method_exists($authenticator, 'login')) {
                    $authenticator->login($this->authenticatedUser);
                }
            } elseif (function_exists('service')) {
                $session = service('session');
                if (is_object($session) && method_exists($session, 'set')) {
                    $session->set('user', $this->authenticatedUser);
                }
            }
        }

        try {
            $request  = $this->buildRequest($method, $uri, $data, $allHeaders, $allCookies, $files, $rawBody);
            $response = new TestResponse($this->dispatch($testHandler, $request));

            $redirects = 0;

            while (
                $this->followRedirects
                && $redirects < $this->maxRedirects
                && $response->status() >= 300
                && $response->status() < 400
                && $response->hasHeader('Location')
            ) {
                $redirects++;
                $location = $response->header('Location');
                $request  = $this->buildRequest('GET', $location, [], $allHeaders, $allCookies, [], null);
                $response = new TestResponse($this->dispatch($testHandler, $request));
            }

            return $response;
        } finally {
            if ($previousCli !== null && function_exists('is_cli')) {
                is_cli($previousCli);
            }
        }
    }

    private function resolveHandler(): mixed
    {
        if ($this->handler !== null) {
            return $this->handler;
        }

        if (function_exists('service') && class_exists('BlitzPHP\\Router\\Dispatcher')) {
            return service('container')->make('BlitzPHP\\Router\\Dispatcher');
        }

        throw new RuntimeException(
            'Aucun handler HTTP fourni. Passez un Dispatcher, un RequestHandlerInterface PSR-15 ou une Closure à http($handler).',
        );
    }

    private function dispatch(mixed $handler, ServerRequestInterface $request): ResponseInterface
    {
        if ($handler instanceof Closure) {
            $result = $handler($request);
            if (! $result instanceof ResponseInterface) {
                throw new RuntimeException('La Closure HTTP doit retourner une instance de Psr\\Http\\Message\\ResponseInterface.');
            }

            return $result;
        }

        if ($handler instanceof RequestHandlerInterface) {
            return $handler->handle($request);
        }

        if (is_object($handler) && method_exists($handler, 'setRequest') && method_exists($handler, 'run')) {
            $handler->setRequest($request);
            $result = $handler->run($this->routes, true);

            if (! $result instanceof ResponseInterface) {
                throw new RuntimeException('Le Dispatcher BlitzPHP doit retourner une instance de ResponseInterface.');
            }

            return $result;
        }

        throw new InvalidArgumentException('Handler HTTP invalide.');
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $headers
     * @param array<string, string> $cookies
     * @param array<string, mixed>  $files
     */
    private function buildRequest(
        string $method,
        string $uri,
        array $data,
        array $headers,
        array $cookies,
        array $files,
        ?string $rawBody,
    ): ServerRequestInterface {
        $parsedUrl = parse_url($uri);
        $query     = $this->defaultQuery;
        if (isset($parsedUrl['query'])) {
            $parsedQuery = [];
            parse_str($parsedUrl['query'], $parsedQuery);
            $query = array_merge($query, $parsedQuery);
        }

        $server = array_merge($this->defaultServer, [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI'    => $uri,
        ]);

        if (isset($parsedUrl['host'])) {
            $server['HTTP_HOST'] = $parsedUrl['host'] . (isset($parsedUrl['port']) ? ':' . $parsedUrl['port'] : '');
        }
        if (isset($parsedUrl['scheme'])) {
            $server['HTTPS'] = $parsedUrl['scheme'] === 'https' ? 'on' : 'off';
        }

        foreach ($headers as $name => $value) {
            $normalized = strtoupper(str_replace('-', '_', $name));
            if ($normalized === 'CONTENT_TYPE') {
                $server['CONTENT_TYPE'] = $value;
            } elseif ($normalized === 'CONTENT_LENGTH') {
                $server['CONTENT_LENGTH'] = $value;
            } else {
                $server['HTTP_' . $normalized] = $value;
            }
        }

        if ($rawBody !== null) {
            $server['BLITZPHP_INPUT'] = $rawBody;
        }

        if (function_exists('service') && class_exists('BlitzPHP\\Http\\ServerRequestFactory')) {
            $factoryClass = 'BlitzPHP\\Http\\ServerRequestFactory';

            /** @var ServerRequestInterface $request */
            $request = $factoryClass::fromGlobals(
                server: $server,
                query: $query,
                parsedBody: $rawBody === null ? $data : [],
                cookies: $cookies,
                files: $files,
            );

            foreach ($headers as $name => $value) {
                $request = $request->withHeader($name, $value);
            }

            return $this->applyRequestAttributes($request);
        }

        if (class_exists('GuzzleHttp\\Psr7\\ServerRequest')) {
            $request = new ServerRequest(
                $method,
                $uri,
                $headers,
                $rawBody,
                '1.1',
                $server,
            );

            $request = $request
                ->withQueryParams($query)
                ->withParsedBody($rawBody === null && $data !== [] ? $data : null)
                ->withCookieParams($cookies)
                ->withUploadedFiles($files);

            return $this->applyRequestAttributes($request);
        }

        throw new RuntimeException('Aucune fabrique PSR-7 ServerRequest disponible (BlitzPHP\\Http\\ServerRequestFactory ou GuzzleHttp\\Psr7\\ServerRequest).');
    }

    private function applyRequestAttributes(ServerRequestInterface $request): ServerRequestInterface
    {
        if ($this->authenticatedUser !== null) {
            $request = $request->withAttribute('user', $this->authenticatedUser);
        }

        if ($this->withoutMws !== null) {
            $request = $request->withAttribute('_without_middleware', $this->withoutMws);
        }

        return $request;
    }
}
