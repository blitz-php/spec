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
 * Collecteur et assertions pour les e-mails simulés (façon Mail::fake() de Laravel).
 */
class FakeMail
{
    private static ?self $active = null;

    /**
     * @var list<array<string, mixed>>
     */
    private array $messages = [];

    public static function activate(): self
    {
        return self::$active = new self();
    }

    public static function active(): ?self
    {
        return self::$active;
    }

    public static function resetActive(): void
    {
        self::$active = null;
    }

    /**
     * Enregistre un e-mail intercepté.
     *
     * @param array<string, mixed> $message
     */
    public function record(array $message): self
    {
        $this->messages[] = $message;

        return $this;
    }

    /**
     * Retourne tous les e-mails enregistrés (optionnellement filtrés par closure).
     *
     * @param (Closure(array<string, mixed>): bool)|null $filter
     *
     * @return list<array<string, mixed>>
     */
    public function sent(?Closure $filter = null): array
    {
        if ($filter === null) {
            return $this->messages;
        }

        return array_values(array_filter($this->messages, $filter));
    }

    public function reset(): self
    {
        $this->messages = [];

        return $this;
    }

    /**
     * @param Closure(array<string, mixed>): bool|string $toOrFilter
     */
    public function assertSent(Closure|string $toOrFilter, ?int $times = null): self
    {
        $matched = $this->matching($toOrFilter);

        if ($times !== null) {
            expect(count($matched))->toBe($times);
        } else {
            expect(count($matched))->toBeGreaterThan(0);
        }

        return $this;
    }

    /**
     * @param Closure(array<string, mixed>): bool|string $toOrFilter
     */
    public function assertNotSent(Closure|string $toOrFilter): self
    {
        expect(count($this->matching($toOrFilter)))->toBe(0);

        return $this;
    }

    public function assertNothingSent(): self
    {
        expect($this->messages)->toHaveLength(0);

        return $this;
    }

    public function assertSentCount(int $count): self
    {
        expect($this->messages)->toHaveLength($count);

        return $this;
    }

    /**
     * @param Closure(array<string, mixed>): bool|string $toOrFilter
     *
     * @return list<array<string, mixed>>
     */
    private function matching(Closure|string $toOrFilter): array
    {
        if ($toOrFilter instanceof Closure) {
            return $this->sent($toOrFilter);
        }

        return $this->sent(static function (array $mail) use ($toOrFilter): bool {
            $recipients = (array) ($mail['to'] ?? []);

            if (in_array($toOrFilter, $recipients, true)) {
                return true;
            }

            foreach ($recipients as $key => $value) {
                if ($key === $toOrFilter || $value === $toOrFilter) {
                    return true;
                }
            }

            return false;
        });
    }
}
