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

use Closure;
use RuntimeException;
use Throwable;

/**
 * Testeur fonctionnel pour commandes console Klinge ou handlers CLI personnalisés.
 */
class ConsoleTester
{
    public function __construct(
        private mixed $console = null,
    ) {
    }

    /**
     * Exécute une commande console via une ligne brute (ex. 'about --no-header').
     */
    public function call(string $commandLine): CommandResult
    {
        $console = $this->resolveConsole();

        if ($console instanceof Closure) {
            return $this->invokeClosure($console, $commandLine);
        }

        if (is_object($console) && method_exists($console, 'callRaw')) {
            return $this->capture(static function () use ($console, $commandLine): int {
                $code = $console->callRaw($commandLine);

                return is_int($code) ? $code : 0;
            });
        }

        throw new RuntimeException('Console invalide fournie à ConsoleTester.');
    }

    /**
     * Exécute une commande console par nom avec arguments et options structurés.
     *
     * @param array<int|string, mixed> $arguments
     * @param array<string, mixed>     $options
     */
    public function run(string $commandName, array $arguments = [], array $options = []): CommandResult
    {
        $console = $this->resolveConsole();

        if ($console instanceof Closure) {
            return $this->invokeClosure($console, $commandName, $arguments, $options);
        }

        if (is_object($console) && method_exists($console, 'call')) {
            return $this->capture(static function () use ($console, $commandName, $arguments, $options): int {
                $code = $console->call($commandName, $arguments, $options);

                return is_int($code) ? $code : 0;
            });
        }

        throw new RuntimeException('Console invalide fournie à ConsoleTester.');
    }

    /**
     * @param Closure(): int $callback
     */
    private function capture(Closure $callback): CommandResult
    {
        $level = ob_get_level();
        ob_start();

        try {
            $exitCode = $callback();
            $output   = (string) ob_get_clean();

            return new CommandResult($exitCode, $output);
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }
    }

    /**
     * @param array<int|string, mixed> $arguments
     * @param array<string, mixed>     $options
     */
    private function invokeClosure(Closure $closure, string $command, array $arguments = [], array $options = []): CommandResult
    {
        $captured = '';
        $level    = ob_get_level();
        ob_start();

        try {
            $result   = $closure($command, $arguments, $options);
            $captured = (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }

        if (is_array($result)) {
            return new CommandResult(
                (int) ($result['exitCode'] ?? 0),
                (string) ($result['output'] ?? $captured),
            );
        }

        return new CommandResult(is_int($result) ? $result : 0, $captured);
    }

    private function resolveConsole(): mixed
    {
        if ($this->console !== null) {
            return $this->console;
        }

        if (function_exists('service') && class_exists('BlitzPHP\\Cli\\Console\\Console')) {
            return service('BlitzPHP\\Cli\\Console\\Console');
        }

        throw new RuntimeException('Aucune instance Console disponible. Passez une Console ou une Closure à cli($console).');
    }
}
