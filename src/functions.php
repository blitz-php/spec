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

namespace BlitzPHP\Spec {
    use BlitzPHP\Spec\Browser\Browser;
    use BlitzPHP\Spec\Browser\BrowserManager;
    use BlitzPHP\Spec\Console\ConsoleTester;
    use BlitzPHP\Spec\Database\DatabaseTester;
    use BlitzPHP\Spec\DataProvider\CasesBuilder;
    use BlitzPHP\Spec\Fakes\FakeCache;
    use BlitzPHP\Spec\Fakes\FakeEvent;
    use BlitzPHP\Spec\Fakes\FakeMail;
    use BlitzPHP\Spec\Http\HttpTestClient;
    use BlitzPHP\Spec\Mocking\MockeryBridge;
    use BlitzPHP\Spec\Time\PendingTimeTravel;
    use BlitzPHP\Spec\Time\TimeTraveler;
    use Closure;
    use DateTimeImmutable;
    use DateTimeInterface;
    use Kahlan\Suite;
    use Mockery\LegacyMockInterface;
    use Mockery\MockInterface;
    use RuntimeException;

    /**
     * Crée un fournisseur de cas paramétrés (data provider) dans la suite Kahlan courante.
     *
     * @param Closure|iterable<mixed, mixed> $cases
     */
    function withEach(Closure|iterable $cases, ?int $timeout = null, string $type = 'normal'): CasesBuilder
    {
        $suite = Suite::current();
        if ($suite === null) {
            throw new RuntimeException('withEach() doit être appelé à l\'intérieur d\'un bloc describe() ou context().');
        }

        return new CasesBuilder($suite, $cases, $timeout, $type);
    }

    /**
     * Variante focus de withEach().
     *
     * @param Closure|iterable<mixed, mixed> $cases
     */
    function fwithEach(Closure|iterable $cases, ?int $timeout = null): CasesBuilder
    {
        return withEach($cases, $timeout, 'focus');
    }

    /**
     * Variante exclude de withEach().
     *
     * @param Closure|iterable<mixed, mixed> $cases
     */
    function xwithEach(Closure|iterable $cases, ?int $timeout = null): CasesBuilder
    {
        return withEach($cases, $timeout, 'exclude');
    }

    /**
     * Crée un mock Mockery.
     *
     * @return LegacyMockInterface&MockInterface
     */
    function mock(mixed ...$args): MockInterface
    {
        return MockeryBridge::mock(...$args);
    }

    /**
     * Crée un spy Mockery.
     *
     * @return LegacyMockInterface&MockInterface
     */
    function spy(mixed ...$args): MockInterface
    {
        return MockeryBridge::spy(...$args);
    }

    /**
     * Crée un client de test HTTP fonctionnel.
     */
    function http(mixed $handler = null): HttpTestClient
    {
        return new HttpTestClient($handler);
    }

    /**
     * Crée un client de test HTTP authentifié en tant qu'utilisateur donné.
     */
    function actingAs(object $user, ?string $guard = null, mixed $handler = null): HttpTestClient
    {
        return http($handler)->actingAs($user, $guard);
    }

    /**
     * Crée un testeur de base de données.
     */
    function database(mixed $connection = null): DatabaseTester
    {
        return new DatabaseTester($connection);
    }

    /**
     * Crée un testeur de commandes console Klinge.
     */
    function cli(mixed $console = null): ConsoleTester
    {
        return new ConsoleTester($console);
    }

    /**
     * Exécute un scénario de test dans un navigateur réel.
     *
     * @param Closure(Browser): void $callback
     * @param array<string, mixed>   $options
     */
    function browse(Closure $callback, array $options = []): void
    {
        BrowserManager::browse($callback, $options);
    }

    /**
     * Active un espion d'envoi d'e-mails (et remplace le service mail si disponible).
     */
    function fakeMail(): FakeMail
    {
        return FakeMail::activate();
    }

    /**
     * Crée et attache un espion d'événements au gestionnaire donné (ou au service 'event' BlitzPHP).
     */
    function fakeEvents(?object $manager = null): FakeEvent
    {
        $fake = new FakeEvent();

        if ($manager === null && function_exists('service')) {
            $resolved = service('event');
            if (is_object($resolved)) {
                $manager = $resolved;
            }
        }

        if ($manager !== null) {
            $fake->attachTo($manager);
        }

        return $fake;
    }

    /**
     * Crée un dépôt de cache en mémoire factice pour les assertions de test.
     */
    function fakeCache(): FakeCache
    {
        return new FakeCache();
    }

    /**
     * Gèle l'horloge de test sur une date donnée (ou l'instant présent).
     */
    function freezeTime(DateTimeInterface|string|null $date = null, ?Closure $callback = null): DateTimeImmutable
    {
        return TimeTraveler::freeze($date, $callback);
    }

    /**
     * Démarre un déplacement temporel fluide (ex: travel(5)->days()).
     */
    function travel(int $value): PendingTimeTravel
    {
        return TimeTraveler::travel($value);
    }

    /**
     * Restaure l'horloge réelle.
     */
    function travelBack(): void
    {
        TimeTraveler::travelBack();
    }
}

namespace {
    use BlitzPHP\Spec\Browser\Browser;
    use BlitzPHP\Spec\Console\ConsoleTester;
    use BlitzPHP\Spec\Database\DatabaseTester;
    use BlitzPHP\Spec\DataProvider\CasesBuilder;
    use BlitzPHP\Spec\Fakes\FakeCache;
    use BlitzPHP\Spec\Fakes\FakeEvent;
    use BlitzPHP\Spec\Fakes\FakeMail;
    use BlitzPHP\Spec\Http\HttpTestClient;
    use BlitzPHP\Spec\Time\PendingTimeTravel;
    use Mockery\LegacyMockInterface;
    use Mockery\MockInterface;

    if (! function_exists('withEach')) {
        /**
         * @param Closure|iterable<mixed, mixed> $cases
         */
        function withEach(Closure|iterable $cases, ?int $timeout = null, string $type = 'normal'): CasesBuilder
        {
            return \BlitzPHP\Spec\withEach($cases, $timeout, $type);
        }
    }

    if (! function_exists('fwithEach')) {
        /**
         * @param Closure|iterable<mixed, mixed> $cases
         */
        function fwithEach(Closure|iterable $cases, ?int $timeout = null): CasesBuilder
        {
            return \BlitzPHP\Spec\fwithEach($cases, $timeout);
        }
    }

    if (! function_exists('xwithEach')) {
        /**
         * @param Closure|iterable<mixed, mixed> $cases
         */
        function xwithEach(Closure|iterable $cases, ?int $timeout = null): CasesBuilder
        {
            return \BlitzPHP\Spec\xwithEach($cases, $timeout);
        }
    }

    if (! function_exists('mock')) {
        /**
         * @return LegacyMockInterface&MockInterface
         */
        function mock(mixed ...$args): MockInterface
        {
            return \BlitzPHP\Spec\mock(...$args);
        }
    }

    if (! function_exists('spy')) {
        /**
         * @return LegacyMockInterface&MockInterface
         */
        function spy(mixed ...$args): MockInterface
        {
            return \BlitzPHP\Spec\spy(...$args);
        }
    }

    if (! function_exists('http')) {
        function http(mixed $handler = null): HttpTestClient
        {
            return \BlitzPHP\Spec\http($handler);
        }
    }

    if (! function_exists('actingAs')) {
        function actingAs(object $user, ?string $guard = null, mixed $handler = null): HttpTestClient
        {
            return \BlitzPHP\Spec\actingAs($user, $guard, $handler);
        }
    }

    if (! function_exists('database')) {
        function database(mixed $connection = null): DatabaseTester
        {
            return \BlitzPHP\Spec\database($connection);
        }
    }

    if (! function_exists('cli')) {
        function cli(mixed $console = null): ConsoleTester
        {
            return \BlitzPHP\Spec\cli($console);
        }
    }

    if (! function_exists('browse')) {
        /**
         * @param Closure(Browser): void $callback
         * @param array<string, mixed>   $options
         */
        function browse(Closure $callback, array $options = []): void
        {
            \BlitzPHP\Spec\browse($callback, $options);
        }
    }

    if (! function_exists('fakeMail')) {
        function fakeMail(): FakeMail
        {
            return \BlitzPHP\Spec\fakeMail();
        }
    }

    if (! function_exists('fakeEvents')) {
        function fakeEvents(?object $manager = null): FakeEvent
        {
            return \BlitzPHP\Spec\fakeEvents($manager);
        }
    }

    if (! function_exists('fakeCache')) {
        function fakeCache(): FakeCache
        {
            return \BlitzPHP\Spec\fakeCache();
        }
    }

    if (! function_exists('freezeTime')) {
        function freezeTime(DateTimeInterface|string|null $date = null, ?Closure $callback = null): DateTimeImmutable
        {
            return \BlitzPHP\Spec\freezeTime($date, $callback);
        }
    }

    if (! function_exists('travel')) {
        function travel(int $value): PendingTimeTravel
        {
            return \BlitzPHP\Spec\travel($value);
        }
    }

    if (! function_exists('travelBack')) {
        function travelBack(): void
        {
            \BlitzPHP\Spec\travelBack();
        }
    }
}
