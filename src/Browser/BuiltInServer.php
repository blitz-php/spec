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

namespace BlitzPHP\Spec\Browser;

use RuntimeException;

/**
 * Démarre et arrête un serveur HTTP PHP intégré pour les tests E2E.
 */
class BuiltInServer
{
    /**
     * @var resource|null
     */
    private $process;

    private int $port = 0;

    public function __construct(
        private string $docroot,
        private string $host = '127.0.0.1',
        ?int $port = null,
        private ?string $router = null,
    ) {
        $this->port = $port ?? $this->findFreePort();
    }

    public function __destruct()
    {
        $this->stop();
    }

    public function start(int $timeoutMs = 5000): string
    {
        if ($this->process !== null) {
            return $this->baseUrl();
        }

        if (! is_dir($this->docroot)) {
            throw new RuntimeException("Répertoire document root introuvable : {$this->docroot}");
        }

        $cmd = sprintf(
            '%s -S %s:%d -t %s',
            escapeshellarg(PHP_BINARY),
            $this->host,
            $this->port,
            escapeshellarg($this->docroot),
        );

        if ($this->router !== null && is_file($this->router)) {
            $cmd .= ' ' . escapeshellarg($this->router);
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($cmd, $descriptors, $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException("Impossible de démarrer le serveur PHP intégré : {$cmd}");
        }

        foreach ($pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }

        $this->process = $process;
        $deadline      = microtime(true) + ($timeoutMs / 1000);

        while (microtime(true) < $deadline) {
            $socket = @fsockopen($this->host, $this->port, $errno, $errstr, 0.1);
            if (is_resource($socket)) {
                fclose($socket);

                return $this->baseUrl();
            }
            usleep(50_000);
        }

        $this->stop();

        throw new RuntimeException("Le serveur PHP intégré sur {$this->baseUrl()} n'a pas répondu dans le délai imparti.");
    }

    public function stop(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
            $this->process = null;
        }
    }

    public function baseUrl(): string
    {
        return "http://{$this->host}:{$this->port}";
    }

    private function findFreePort(): int
    {
        $server = @stream_socket_server("tcp://{$this->host}:0", $errno, $errstr);
        if ($server === false) {
            throw new RuntimeException("Impossible d'allouer un port TCP libre : {$errstr}");
        }

        $name = (string) stream_socket_get_name($server, false);
        fclose($server);

        $pos = strrpos($name, ':');

        return $pos !== false ? (int) substr($name, $pos + 1) : 8085;
    }
}
