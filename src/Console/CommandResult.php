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

namespace BlitzPHP\Spec\Console;

use function Kahlan\expect;

/**
 * Résultat d'une commande console exécutée via ConsoleTester.
 */
class CommandResult
{
    public function __construct(
        private int $exitCode,
        private string $output,
    ) {
    }

    public function exitCode(): int
    {
        return $this->exitCode;
    }

    public function output(): string
    {
        return $this->output;
    }

    public function assertExitCode(int $expected): static
    {
        expect($this->exitCode)->toBe($expected);

        return $this;
    }

    public function assertSuccessful(): static
    {
        return $this->assertExitCode(0);
    }

    public function assertFailed(): static
    {
        expect($this->exitCode)->not->toBe(0);

        return $this;
    }

    public function assertOutputContains(string $needle): static
    {
        expect($this->output)->toContain($needle);

        return $this;
    }

    public function assertOutputDoesNotContain(string $needle): static
    {
        expect($this->output)->not->toContain($needle);

        return $this;
    }

    public function assertOutputMatches(string $pattern): static
    {
        expect($this->output)->toMatch($pattern);

        return $this;
    }

    public function assertOutputEmpty(): static
    {
        expect(trim($this->output))->toBe('');

        return $this;
    }
}
