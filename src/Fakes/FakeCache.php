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

use DateInterval;

use function Kahlan\expect;

/**
 * Dépôt de cache en mémoire autonome avec assertions fluides pour les tests.
 */
class FakeCache
{
    /**
     * @var array<string, mixed>
     */
    private array $store = [];

    public function get(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $this->store) ? $this->store[$key] : $default;
    }

    public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
    {
        $this->store[$key] = $value;

        return true;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->store);
    }

    public function delete(string $key): bool
    {
        if (! array_key_exists($key, $this->store)) {
            return false;
        }

        unset($this->store[$key]);

        return true;
    }

    public function clear(): bool
    {
        $this->store = [];

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->store;
    }

    public function assertHas(string $key): self
    {
        expect($this->has($key))->toBe(true);

        return $this;
    }

    public function assertHasValue(string $key, mixed $expected): self
    {
        $this->assertHas($key);
        expect($this->get($key))->toBe($expected);

        return $this;
    }

    public function assertMissing(string $key): self
    {
        expect($this->has($key))->toBe(false);

        return $this;
    }

    public function assertEmpty(): self
    {
        expect($this->store)->toHaveLength(0);

        return $this;
    }
}
