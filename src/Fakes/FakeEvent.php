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

namespace BlitzPHP\Spec\Fakes;

use Closure;

use function Kahlan\expect;

/**
 * Collecteur et assertions pour les événements émis (façon Event::fake() de Laravel).
 */
class FakeEvent
{
    /**
     * @var list<array{event: string, target: mixed, argv: array<int|string, mixed>}>
     */
    private array $events = [];

    /**
     * Attache cet espion à un EventManager BlitzPHP ou compatible.
     */
    public function attachTo(object $eventManager): self
    {
        if (method_exists($eventManager, 'addMiddleware')) {
            $self = $this;
            $eventManager->addMiddleware('*', static function (string $event, mixed $target = null, array $argv = []) use ($self): void {
                $self->record($event, $target, $argv);
            });
        } elseif (method_exists($eventManager, 'on')) {
            $self = $this;
            $eventManager->on('*', static function (mixed ...$args) use ($self): void {
                $event  = isset($args[0]) && is_string($args[0]) ? $args[0] : '*';
                $target = $args[1] ?? null;
                $argv   = isset($args[2]) && is_array($args[2]) ? $args[2] : [];
                $self->record($event, $target, $argv);
            });
        }

        return $this;
    }

    /**
     * Enregistre un événement émis.
     *
     * @param array<int|string, mixed> $argv
     */
    public function record(string $event, mixed $target = null, array $argv = []): self
    {
        $this->events[] = [
            'event'  => $event,
            'target' => $target,
            'argv'   => $argv,
        ];

        return $this;
    }

    /**
     * Retourne les événements enregistrés (tous ou pour un nom d'événement).
     *
     * @return list<array{event: string, target: mixed, argv: array<int|string, mixed>}>
     */
    public function dispatched(?string $event = null): array
    {
        if ($event === null) {
            return $this->events;
        }

        return array_values(array_filter(
            $this->events,
            static fn (array $entry): bool => $entry['event'] === $event,
        ));
    }

    public function reset(): self
    {
        $this->events = [];

        return $this;
    }

    /**
     * @param (Closure(array{event: string, target: mixed, argv: array<int|string, mixed>}): bool)|null $callback
     */
    public function assertDispatched(string $event, ?Closure $callback = null): self
    {
        $matched = $this->dispatched($event);

        if ($callback !== null) {
            $matched = array_values(array_filter($matched, $callback));
        }

        expect(count($matched))->toBeGreaterThan(0);

        return $this;
    }

    public function assertNotDispatched(string $event): self
    {
        expect($this->dispatched($event))->toHaveLength(0);

        return $this;
    }

    public function assertNothingDispatched(): self
    {
        expect($this->events)->toHaveLength(0);

        return $this;
    }

    public function assertDispatchedTimes(string $event, int $times): self
    {
        expect($this->dispatched($event))->toHaveLength($times);

        return $this;
    }
}
