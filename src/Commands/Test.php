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

namespace BlitzPHP\Spec\Commands;

use BlitzPHP\Cli\Console\Command;
use BlitzPHP\Spec\Config\SpecConfig;
use BlitzPHP\Spec\Console\TestCommandBuilder;

/**
 * Exécute la suite de tests de l'application via blitz-php/spec.
 *
 * @codeCoverageIgnore
 * @internal
 */
final class Test extends Command
{
    protected string $group       = 'Tests';
    protected string $name        = 'test';
    protected string $description = 'Exécute la suite de tests de l\'application.';
    protected string $service     = 'Service d\'exécution des tests';
    protected array $arguments    = [
        'path' => ['Chemin optionnel d\'un fichier ou répertoire de specs à exécuter.'],
    ];
    protected array $options = [
        '--filter'          => ['Filtre les spécifications par motif (--grep).'],
        '--testsuite'       => ['Exécute une suite spécifique (ex: Unit, Feature, Console, Browser).'],
        '--coverage'        => ['Active la couverture de code (niveau 1 à 4).'],
        '--clover'          => ['Exporte le rapport de couverture Clover XML vers un fichier.'],
        '--stop-on-failure' => ['Arrête l\'exécution dès le premier échec (--ff=1).'],
        '--reporter'        => ['Reporter de sortie (dot, verbose, tree, bar, tap).'],
        '--no-colors'       => ['Désactive les couleurs ANSI.'],
        '--no-header'       => ['Masque la bannière d\'en-tête.'],
    ];

    /**
     * {@inheritDoc}
     */
    public function handle()
    {
        $binary = $this->resolveSpecBinary();
        if ($binary === null) {
            $this->error('Binaire `spec` introuvable. Installez `blitz-php/spec` via : composer require --dev blitz-php/spec');

            return EXIT_ERROR;
        }

        $root   = defined('ROOTPATH') ? rtrim(ROOTPATH, '\\/') : (getcwd() ?: '.');
        $config = SpecConfig::load($root);

        $path      = $this->argument('path');
        $testsuite = $this->option('testsuite');

        if ((! is_string($path) || trim($path) === '') && is_string($testsuite) && trim($testsuite) !== '') {
            $suitePath = TestCommandBuilder::resolveTestsuitePath($root, trim($testsuite), $config);
            if (! is_dir($suitePath) && ! is_file($suitePath)) {
                $this->error(sprintf("Suite de tests '%s' introuvable (%s).", trim($testsuite), $suitePath));

                return EXIT_ERROR;
            }
        }

        $coverageLevel = $this->option('coverage');
        $command       = TestCommandBuilder::build(PHP_BINARY, $binary, [
            'path'            => $path,
            'testsuite'       => $testsuite,
            'filter'          => $this->option('filter'),
            'coverage'        => $coverageLevel,
            'clover'          => $this->option('clover'),
            'stop-on-failure' => (bool) $this->option('stop-on-failure'),
            'reporter'        => $this->option('reporter'),
            'no-colors'       => (bool) $this->option('no-colors'),
            'no-header'       => (bool) $this->option('no-header'),
        ], $root, $config);

        $env = getenv();
        if (! is_array($env)) {
            $env = [];
        }
        $env['ENVIRONMENT'] = 'testing';
        if ($coverageLevel !== null && $coverageLevel !== false) {
            $env['XDEBUG_MODE'] = 'coverage';
        }

        $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $root, $env);
        if (! is_resource($process)) {
            $this->error('Impossible de lancer le processus de test `spec`.');

            return EXIT_ERROR;
        }

        return proc_close($process);
    }

    /**
     * Résout le chemin vers le binaire `spec` installé dans vendor.
     */
    protected function resolveSpecBinary(): ?string
    {
        $vendorDir = defined('VENDOR_PATH')
            ? rtrim(VENDOR_PATH, '\\/')
            : rtrim(ROOTPATH, '\\/') . DIRECTORY_SEPARATOR . 'vendor';

        $candidates = [
            $vendorDir . DIRECTORY_SEPARATOR . 'blitz-php' . DIRECTORY_SEPARATOR . 'spec' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'spec',
            $vendorDir . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'spec',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
