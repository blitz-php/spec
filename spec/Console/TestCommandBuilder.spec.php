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

use BlitzPHP\Spec\Console\TestCommandBuilder;

use function Kahlan\expect;

describe('Console / TestCommandBuilder', function (): void {
    it('construit la ligne de commande avec chemin résolu et options échappées', function (): void {
        $root    = DIRECTORY_SEPARATOR === '\\' ? 'D:\\project\\app' : '/project/app';
        $cmdLine = TestCommandBuilder::build(
            '/usr/bin/php',
            '/path/to/bin/spec',
            [
                'path'            => 'spec/Unit/Sample.spec.php',
                'filter'          => 'Sample',
                'coverage'        => '3',
                'clover'          => 'clover.xml',
                'stop-on-failure' => true,
                'reporter'        => 'verbose',
                'no-colors'       => true,
                'no-header'       => true,
            ],
            $root,
            []
        );

        $expectedSpec = $root . DIRECTORY_SEPARATOR . 'spec' . DIRECTORY_SEPARATOR . 'Unit' . DIRECTORY_SEPARATOR . 'Sample.spec.php';

        expect($cmdLine)->toContain('--spec=' . $expectedSpec);
        expect($cmdLine)->toContain('--grep=Sample');
        expect($cmdLine)->toContain('--coverage=3');
        expect($cmdLine)->toContain('--clover=clover.xml');
        expect($cmdLine)->toContain('--ff=1');
        expect($cmdLine)->toContain('--reporter=verbose');
        expect($cmdLine)->toContain('--no-colors');
        expect($cmdLine)->toContain('--no-header');
    });

    it('résout une suite depuis la configuration app/Config/spec.php insensible à la casse', function (): void {
        $root   = DIRECTORY_SEPARATOR === '\\' ? 'D:\\project\\app' : '/project/app';
        $config = [
            'suites' => [
                'unit' => 'tests/Unit',
                'ddd'  => 'domain/Tests',
            ],
        ];

        $cmdLine = TestCommandBuilder::build(
            'php',
            'bin/spec',
            ['testsuite' => 'DDD'],
            $root,
            $config
        );

        $expected = $root . DIRECTORY_SEPARATOR . 'domain' . DIRECTORY_SEPARATOR . 'Tests';

        expect($cmdLine)->toContain('--spec=' . $expected);
    });

    it('se replie sur spec/<suite> si la suite n\'est pas déclarée dans la config', function (): void {
        $root    = DIRECTORY_SEPARATOR === '\\' ? 'D:\\project\\app' : '/project/app';
        $cmdLine = TestCommandBuilder::build(
            'php',
            'bin/spec',
            ['testsuite' => 'Browser'],
            $root,
            []
        );

        $expected = $root . DIRECTORY_SEPARATOR . 'spec' . DIRECTORY_SEPARATOR . 'Browser';

        expect($cmdLine)->toContain('--spec=' . $expected);
    });
});
