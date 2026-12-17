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

use BlitzPHP\Spec\Browser\Browser;
use BlitzPHP\Spec\Browser\Drivers\ChromeDriver;
use BlitzPHP\Spec\Browser\Drivers\FakeDriver;

describe('Browser / Browser & BrowserManager', function () {
    it('pilote un scénario complet avec FakeDriver et libère le driver', function () {
        $driver = (new FakeDriver())
            ->registerPage('http://localhost/login', '<h1>Connexion</h1><p>Bienvenue</p>', 'Connexion - BlitzPHP')
            ->setElement('#email', '', 'alice@example.com')
            ->setElement('#remember', '', null, true, false)
            ->setElement('.alert', 'Succès', null, true);

        browse(function (Browser $browser) {
            $browser
                ->visit('/login')
                ->assertTitle('Connexion - BlitzPHP')
                ->assertTitleContains('BlitzPHP')
                ->assertUrlIs('http://localhost/login')
                ->assertPathIs('/login')
                ->assertPathBeginsWith('/log')
                ->assertSee('Connexion')
                ->assertDontSee('Erreur fatale')
                ->assertSeeIn('.alert', 'Succès')
                ->assertVisible('.alert')
                ->assertPresent('#email')
                ->assertMissing('#non-existent')
                ->type('#email', 'bob@example.com')
                ->assertInputValue('#email', 'bob@example.com')
                ->check('#remember')
                ->assertChecked('#remember')
                ->uncheck('#remember')
                ->assertNotChecked('#remember')
                ->press('Se connecter');
        }, [
            'driver'  => $driver,
            'baseUrl' => 'http://localhost',
        ]);

        expect($driver->closed)->toBe(true);
        expect($driver->history())->toContain('press:Se connecter');
    });

    it('signale clairement comment installer chrome-php/chrome si absent', function () {
        expect(static fn () => new ChromeDriver())
            ->toThrow(new RuntimeException('Le pilote Chrome nécessite le package optionnel "chrome-php/chrome". Installez-le avec : composer require --dev chrome-php/chrome'));
    });
});
