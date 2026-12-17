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

namespace BlitzPHP\Spec\DataProvider;

use Closure;
use Kahlan\Block\Group;
use ReflectionFunction;

/**
 * Constructeur de cas paramétrés pour Kahlan (inspiré de kahlan/kahlan#422).
 *
 * Permet d'écrire :
 *   withEach([
 *       'cas A' => ['foo', 3],
 *       'cas B' => ['hello', 5],
 *   ])->it('calcule la longueur de', function (string $input, int $expected) { ... });
 */
class CasesBuilder
{
    /**
     * @param Group                          $group   Le groupe Kahlan cible
     * @param Closure|iterable<mixed, mixed> $cases   Les cas de test (tableau, itérateur/générateur ou closure retournant un iterable)
     * @param int|null                       $timeout Délai maximal en secondes
     * @param string                         $type    Type de bloc Kahlan ('normal', 'focus', 'exclude')
     */
    public function __construct(
        private Group $group,
        private Closure|iterable $cases,
        private ?int $timeout = null,
        private string $type = 'normal',
    ) {
    }

    /**
     * Enregistre une spécification `it()` pour chaque jeu de données.
     */
    public function it(string $message, ?Closure $closure = null): Group
    {
        foreach ($this->resolveCases() as $name => $args) {
            $params = is_array($args) ? $args : [$args];

            $this->group->it(
                "{$message} {$name}",
                $this->wrapClosure($closure, $params),
                $this->timeout,
                $this->type,
            );
        }

        return $this->group;
    }

    /**
     * Enregistre un bloc `describe()` pour chaque jeu de données.
     */
    public function describe(string $message, Closure $closure): Group
    {
        foreach ($this->resolveCases() as $name => $args) {
            $params = is_array($args) ? $args : [$args];

            $this->group->describe(
                "{$message} {$name}",
                $this->wrapClosure($closure, $params),
                $this->timeout,
                $this->type,
            );
        }

        return $this->group;
    }

    /**
     * Enregistre un bloc `context()` pour chaque jeu de données.
     */
    public function context(string $message, Closure $closure): Group
    {
        foreach ($this->resolveCases() as $name => $args) {
            $params = is_array($args) ? $args : [$args];

            $this->group->context(
                "{$message} {$name}",
                $this->wrapClosure($closure, $params),
                $this->timeout,
                $this->type,
            );
        }

        return $this->group;
    }

    /**
     * @return iterable<mixed, mixed>
     */
    private function resolveCases(): iterable
    {
        return $this->cases instanceof Closure ? ($this->cases)() : $this->cases;
    }

    /**
     * Enveloppe la closure utilisateur en préservant la liaison `$this` de Kahlan
     * tout en respectant les closures déclarées `static`.
     *
     * @param array<int|string, mixed> $params
     */
    private function wrapClosure(?Closure $closure, array $params): ?Closure
    {
        if ($closure === null) {
            return null;
        }

        $isStatic = (new ReflectionFunction($closure))->isStatic();

        return function () use ($closure, $params, $isStatic) {
            $bound = $isStatic ? $closure : $closure->bindTo($this);

            return ($bound ?? $closure)(...$params);
        };
    }
}
