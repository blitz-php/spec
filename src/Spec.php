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
    public const VERSION = '0.1.0';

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
     * Applique une configuration par défaut zéro-boilerplate lorsqu'aucun fichier de config n'existe.
     */
    public static function applyDefaults(Kahlan $kahlan, ?string $basePath = null): void
    {
        $root        = rtrim($basePath ?? (getcwd() ?: '.'), '\\/ ');
        $commandLine = $kahlan->commandLine();
        $commandLine->option('ff', 'default', 1);

        $srcDirs = [];
        if (is_dir($root . DIRECTORY_SEPARATOR . 'src')) {
            $srcDirs[] = $root . DIRECTORY_SEPARATOR . 'src';
        }
        if (is_dir($root . DIRECTORY_SEPARATOR . 'app')) {
            $srcDirs[] = $root . DIRECTORY_SEPARATOR . 'app';
        }

        if ($srcDirs !== [] && ! $commandLine->exists('src')) {
            $commandLine->set('src', $srcDirs);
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

        $bootstrap = $root . DIRECTORY_SEPARATOR . 'spec' . DIRECTORY_SEPARATOR . 'bootstrap.php';
        if (is_file($bootstrap)) {
            require_once $bootstrap;
        }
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
