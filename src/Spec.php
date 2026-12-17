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

namespace BlitzPHP\Spec;

use BlitzPHP\Spec\Config\SpecConfig;
use BlitzPHP\Spec\Fakes\FakeMail;
use BlitzPHP\Spec\Matchers\ToBeJson;
use BlitzPHP\Spec\Matchers\ToContainJson;
use BlitzPHP\Spec\Matchers\ToHaveExitCode;
use BlitzPHP\Spec\Matchers\ToHaveHeader;
use BlitzPHP\Spec\Matchers\ToHaveJsonPath;
use BlitzPHP\Spec\Matchers\ToHaveStatus;
use BlitzPHP\Spec\Matchers\ToRedirectTo;
use BlitzPHP\Spec\Mocking\MockeryBridge;
use BlitzPHP\Spec\Time\TimeTraveler;
use Closure;
use Kahlan\Cli\Kahlan;
use Kahlan\Filter\Filters;
use Kahlan\Matcher;
use Kahlan\Reporter\Coverage;
use Kahlan\Reporter\Coverage\Driver\Phpdbg;
use Kahlan\Reporter\Coverage\Driver\Xdebug;

/**
 * Point d'entrée et orchestration de BlitzPHP Spec au-dessus de Kahlan & Mockery.
 */
final class Spec
{
    public const VERSION = '1.1.0';

    private static bool $booted = false;

    /**
     * Initialise les extensions BlitzPHP Spec sur l'instance Kahlan.
     */
    public static function boot(Kahlan $kahlan): void
    {
        if (self::$booted) {
            return;
        }

        self::$booted = true;

        self::registerMatchers();

        Filters::apply($kahlan, 'matchers', function ($next) {
            self::registerMatchers();

            return $next();
        });

        $suite = $kahlan->suite();
        if ($suite !== null) {
            $suite->root()->afterEach(function (): void {
                MockeryBridge::close();
                TimeTraveler::travelBack();
                FakeMail::resetActive();
            });
        }
    }

    /**
     * Configure Kahlan à partir de `app/Config/spec.php` (ou des valeurs par défaut).
     */
    public static function configure(Kahlan $kahlan, string $root): void
    {
        $config      = SpecConfig::load($root);
        $commandLine = $kahlan->commandLine();

        $commandLine->option('ff', 'default', ! empty($config['fail_fast']) ? 1 : 0);

        if (is_string($config['reporter'] ?? null) && $config['reporter'] !== '') {
            $commandLine->option('reporter', 'default', $config['reporter']);
        }

        $specPaths = self::resolveExistingPaths($root, $config['paths'] ?? []);
        if ($specPaths !== []) {
            $commandLine->option('spec', 'default', $specPaths);
        }

        $srcDirs = self::resolveExistingPaths($root, $config['src'] ?? []);
        if ($srcDirs !== []) {
            $commandLine->option('src', 'default', $srcDirs);
        }

        Filters::apply($kahlan, 'coverage', function ($next) use ($kahlan, $commandLine, $srcDirs) {
            if (! extension_loaded('xdebug') && PHP_SAPI !== 'phpdbg') {
                return $next();
            }

            if ($commandLine->get('coverage') === null) {
                return $next();
            }

            $reporters = $kahlan->reporters();
            $coverage  = new Coverage([
                'verbosity' => $commandLine->get('coverage'),
                'driver'    => PHP_SAPI !== 'phpdbg' ? new Xdebug() : new Phpdbg(),
                'path'      => $srcDirs !== [] ? $srcDirs : (array) $commandLine->get('src'),
                'colors'    => ! $commandLine->get('no-colors'),
            ]);
            $reporters->add('coverage', $coverage);

            return $next();
        });

        $bootstrap = $config['bootstrap'] ?? null;
        if (is_string($bootstrap) && trim($bootstrap) !== '') {
            $bootstrapPath = SpecConfig::resolvePath($root, $bootstrap);
            if (is_file($bootstrapPath)) {
                require_once $bootstrapPath;
            }
        }

        $build = $config['build'] ?? null;
        if ($build instanceof Closure) {
            $build($kahlan);
        }
    }

    /**
     * Applique une configuration par défaut zéro-boilerplate lorsqu'aucun fichier de config n'existe.
     *
     * @deprecated Utilisez {@see self::configure()} à la place.
     */
    public static function applyDefaults(Kahlan $kahlan, ?string $basePath = null): void
    {
        self::configure($kahlan, $basePath ?? (getcwd() ?: '.'));
    }

    /**
     * @return list<string>
     */
    private static function resolveExistingPaths(string $root, mixed $paths): array
    {
        $resolved = [];

        foreach ((array) $paths as $path) {
            if (! is_string($path) || trim($path) === '') {
                continue;
            }

            $candidate = SpecConfig::resolvePath($root, $path);
            if (file_exists($candidate)) {
                $resolved[] = $candidate;
            }
        }

        return $resolved;
    }

    /**
     * Enregistre les matchers personnalisés de BlitzPHP Spec dans Kahlan.
     */
    public static function registerMatchers(): void
    {
        Matcher::register('toHaveStatus', ToHaveStatus::class);
        Matcher::register('toBeJson', ToBeJson::class);
        Matcher::register('toHaveHeader', ToHaveHeader::class);
        Matcher::register('toRedirectTo', ToRedirectTo::class);
        Matcher::register('toContainJson', ToContainJson::class);
        Matcher::register('toHaveJsonPath', ToHaveJsonPath::class);
        Matcher::register('toHaveExitCode', ToHaveExitCode::class);
    }

    /**
     * Charge les fonctions globales mockées (`is_cli()`, `is_online()`) en contexte de test uniquement.
     */
    public static function loadCommonMocks(): void
    {
        require_once __DIR__ . '/Mock/MockCommon.php';
    }
}
