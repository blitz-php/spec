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

describe('Console / ConsoleTester', function () {
    beforeEach(function () {
        $this->console = cli(static function (string $command, array $arguments = [], array $options = []): int {
            if ($command === 'about --no-header') {
                echo 'BlitzPHP v1.x';

                return 0;
            }

            if ($command === 'users:sync') {
                $target = (string) ($arguments['source'] ?? 'unknown');
                echo "Sync {$target}";

                return ! empty($options['fail']) ? 4 : 0;
            }

            return 1;
        });
    });

    it('capture la sortie et vérifie le code de succès avec call()', function () {
        $result = $this->console->call('about --no-header');

        $result
            ->assertSuccessful()
            ->assertExitCode(0)
            ->assertOutputContains('BlitzPHP')
            ->assertOutputDoesNotContain('Error')
            ->assertOutputMatches('/v1\.x/');

        expect($result)->toHaveExitCode(0);
    });

    it('passe des arguments et options avec run() et gère les échecs', function () {
        $result = $this->console->run('users:sync', ['source' => 'import.csv'], ['fail' => true]);

        $result
            ->assertFailed()
            ->assertExitCode(4)
            ->assertOutputContains('Sync import.csv');

        expect($result)->toHaveExitCode(4);
    });
});
