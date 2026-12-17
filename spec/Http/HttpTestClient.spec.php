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

use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

describe('Http / HttpTestClient & TestResponse', function () {
    beforeEach(function () {
        $this->handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $path   = $request->getUri()->getPath();
                $method = $request->getMethod();

                if ($path === '/ping') {
                    return new Response(200, ['Content-Type' => 'text/html'], '<h1>Pong BlitzPHP</h1>');
                }

                if ($path === '/api/users' && $method === 'POST') {
                    $raw  = (string) $request->getBody();
                    $data = $raw !== '' ? json_decode($raw, true) : $request->getParsedBody();

                    return new Response(
                        201,
                        [
                            'Content-Type' => 'application/json',
                            'Set-Cookie'   => 'session_id=abc123; Path=/; HttpOnly',
                        ],
                        json_encode([
                            'status' => true,
                            'user'   => [
                                'name'  => $data['name'] ?? null,
                                'email' => $data['email'] ?? null,
                            ],
                            'auth' => $request->getHeaderLine('Authorization'),
                        ], JSON_THROW_ON_ERROR),
                    );
                }

                if ($path === '/me') {
                    $user = $request->getAttribute('user');

                    return new Response(
                        200,
                        ['Content-Type' => 'application/json'],
                        json_encode([
                            'user'               => is_object($user) ? ($user->email ?? null) : null,
                            'without_middleware' => $request->getAttribute('_without_middleware'),
                            'page'               => $request->getQueryParams()['page'] ?? null,
                        ], JSON_THROW_ON_ERROR),
                    );
                }

                if ($path === '/download') {
                    return new Response(
                        200,
                        ['Content-Disposition' => 'attachment; filename="rapport.pdf"'],
                        'pdf-bytes',
                    );
                }

                if ($path === '/old-page') {
                    return new Response(302, ['Location' => '/ping']);
                }

                return new Response(404, ['Content-Type' => 'application/json'], json_encode(['error' => 'Not found'], JSON_THROW_ON_ERROR));
            }
        };
    });

    it('exécute une requête GET et vérifie le HTML et les en-têtes', function () {
        $response = http($this->handler)->get('/ping');

        $response
            ->assertOk()
            ->assertSuccessful()
            ->assertHeader('Content-Type', 'text/html')
            ->assertSee('Pong')
            ->assertSeeInOrder(['<h1>', 'Pong', 'BlitzPHP', '</h1>'])
            ->assertDontSee('Erreur');

        expect($response)->toHaveStatus(200);
        expect($response)->toHaveHeader('Content-Type', 'text/html');
    });

    it('envoie du JSON avec Bearer token et vérifie les matchers et assertions JSON', function () {
        $response = http($this->handler)
            ->withToken('secret-token')
            ->postJson('/api/users', [
                'name'  => 'Alice',
                'email' => 'alice@example.com',
            ]);

        $response
            ->assertCreated()
            ->assertCookie('session_id', 'abc123')
            ->assertCookieMissing('unknown')
            ->assertJson(['status' => true, 'user' => ['name' => 'Alice']])
            ->assertJsonPath('user.email', 'alice@example.com')
            ->assertJsonPath('auth', 'Bearer secret-token')
            ->assertJsonStructure(['status', 'user' => ['name', 'email'], 'auth'])
            ->assertJsonMissing(['status' => false]);

        expect($response)->toHaveStatus(201);
        expect($response)->toBeJson();
        expect($response)->toContainJson(['user' => ['name' => 'Alice']]);
        expect($response)->toHaveJsonPath('user.name', 'Alice');
    });

    it('détecte et suit les redirections sur demande', function () {
        $redirect = http($this->handler)->get('/old-page');
        $redirect->assertRedirect('/ping');
        expect($redirect)->toRedirectTo('/ping');

        $followed = http($this->handler)->followingRedirects()->get('/old-page');
        $followed->assertOk()->assertSee('Pong BlitzPHP');
    });

    it('détecte les erreurs client 404', function () {
        $response = http($this->handler)->get('/absent');

        $response->assertNotFound()->assertClientError();
        expect($response)->toHaveStatus(404);
    });

    it('supporte actingAs(), withoutMiddleware(), withQuery(), flushHeaders(), assertHeaderContains() et assertDownload()', function () {
        $user = (object) ['id' => 1, 'email' => 'admin@blitzphp.com'];

        $response = actingAs($user, null, $this->handler)
            ->withoutMiddleware('auth')
            ->withQuery(['page' => '3'])
            ->withHeader('X-Temp', '1')
            ->flushHeaders()
            ->get('/me');

        $response
            ->assertOk()
            ->assertHeaderContains('Content-Type', 'application/json')
            ->assertJsonPath('user', 'admin@blitzphp.com')
            ->assertJsonPath('without_middleware', ['auth'])
            ->assertJsonPath('page', '3');

        http($this->handler)
            ->get('/download')
            ->assertOk()
            ->assertDownload('rapport.pdf');
    });
});
