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

use BlitzPHP\Spec\Config\Registrar;
use BlitzPHP\Spec\Config\SpecConfig;
use BlitzPHP\Spec\Spec;
use Kahlan\Box\Box;
use Kahlan\Cli\Kahlan;
use Kahlan\Jit\ClassLoader;
use Kahlan\Suite;

use function Kahlan\expect;

describe('Config / SpecConfig', function (): void {
    beforeEach(function (): void {
        $this->tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'blitz-spec-config-' . uniqid('', true);
        mkdir($this->tempRoot, 0o777, true);
    });

    afterEach(function (): void {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->tempRoot, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        rmdir($this->tempRoot);
    });

    it('charge les valeurs par défaut pour un composant sans app/', function (): void {
        mkdir($this->tempRoot . DIRECTORY_SEPARATOR . 'src', 0o777, true);

        $config = SpecConfig::load($this->tempRoot);

        expect($config['paths'])->toBe(['spec']);
        expect($config['src'])->toBe(['src']);
        expect($config['bootstrap'])->toBe('spec/bootstrap.php');
        expect($config['reporter'])->toBe('dot');
        expect($config['fail_fast'])->toBe(true);
        expect($config['suites'])->toBe([
            'unit'    => 'spec/Unit',
            'feature' => 'spec/Feature',
        ]);
        expect($config['build'])->toBeNull();
    });

    it('détecte src/ et app/ dans les valeurs par défaut lorsqu\'ils existent', function (): void {
        mkdir($this->tempRoot . DIRECTORY_SEPARATOR . 'src', 0o777, true);
        mkdir($this->tempRoot . DIRECTORY_SEPARATOR . 'app', 0o777, true);

        $config = SpecConfig::load($this->tempRoot);

        expect($config['src'])->toBe(['src', 'app']);
    });

    it('fusionne app/Config/spec.php avec les valeurs par défaut', function (): void {
        mkdir($this->tempRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config', 0o777, true);
        file_put_contents(
            $this->tempRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'spec.php',
            "<?php\nreturn [\n    'src' => ['app', 'domain'],\n    'fail_fast' => false,\n    'reporter' => 'verbose',\n];\n"
        );

        $config = SpecConfig::load($this->tempRoot);

        expect($config['src'])->toBe(['app', 'domain']);
        expect($config['fail_fast'])->toBe(false);
        expect($config['reporter'])->toBe('verbose');
        expect($config['paths'])->toBe(['spec']);
    });

    it('résout les chemins relatifs et conserve les chemins absolus', function (): void {
        $root = DIRECTORY_SEPARATOR === '\\' ? 'D:\\project\\app' : '/project/app';

        expect(SpecConfig::resolvePath($root, 'spec/Unit'))
            ->toBe($root . DIRECTORY_SEPARATOR . 'spec' . DIRECTORY_SEPARATOR . 'Unit');
        expect(SpecConfig::resolvePath($root, '/var/www/spec'))
            ->toBe('/var/www/spec');
        expect(SpecConfig::resolvePath($root, 'D:\\other\\spec'))
            ->toBe('D:\\other\\spec');
        expect(SpecConfig::resolvePath($root, 'C:/other/spec'))
            ->toBe('C:/other/spec');
    });

    it('déclare le fichier spec publiable via Registrar', function (): void {
        expect(Registrar::config())->toBe(['spec']);
    });

    it('configure Kahlan depuis app/Config/spec.php et exécute la closure build', function (): void {
        mkdir($this->tempRoot . DIRECTORY_SEPARATOR . 'spec' . DIRECTORY_SEPARATOR . 'Unit', 0o777, true);
        mkdir($this->tempRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config', 0o777, true);
        mkdir($this->tempRoot . DIRECTORY_SEPARATOR . 'domain', 0o777, true);

        $bootstrapFlag = $this->tempRoot . DIRECTORY_SEPARATOR . 'bootstrapped.flag';
        file_put_contents(
            $this->tempRoot . DIRECTORY_SEPARATOR . 'spec' . DIRECTORY_SEPARATOR . 'bootstrap.php',
            "<?php\nfile_put_contents(" . var_export($bootstrapFlag, true) . ", 'ok');\n"
        );

        $GLOBALS['__blitz_spec_test_build_instance'] = null;
        file_put_contents(
            $this->tempRoot . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'spec.php',
            "<?php\nuse Kahlan\\Cli\\Kahlan;\nreturn [\n    'paths' => ['spec/Unit'],\n    'src' => ['app', 'domain'],\n    'fail_fast' => false,\n    'reporter' => 'tree',\n    'build' => static function (Kahlan \$kahlan): void {\n        \$GLOBALS['__blitz_spec_test_build_instance'] = \$kahlan;\n    },\n];\n"
        );

        $box = new Box();
        $box->service('suite.global', fn (): Suite => new Suite());

        $kahlan = new Kahlan([
            'autoloader' => new ClassLoader(),
            'suite'      => $box->get('suite.global'),
        ]);
        $kahlan->loadConfig(['spec']);

        Spec::configure($kahlan, $this->tempRoot);

        expect(is_file($bootstrapFlag))->toBe(true);
        expect($kahlan->commandLine()->get('spec'))->toBe([
            $this->tempRoot . DIRECTORY_SEPARATOR . 'spec' . DIRECTORY_SEPARATOR . 'Unit',
        ]);
        expect($kahlan->commandLine()->get('src'))->toBe([
            $this->tempRoot . DIRECTORY_SEPARATOR . 'app',
            $this->tempRoot . DIRECTORY_SEPARATOR . 'domain',
        ]);
        expect($kahlan->commandLine()->get('ff'))->toBe(0);
        expect($kahlan->commandLine()->get('reporter'))->toBe(['tree']);
        expect($GLOBALS['__blitz_spec_test_build_instance'])->toBe($kahlan);

        unset($GLOBALS['__blitz_spec_test_build_instance']);
    });
});
