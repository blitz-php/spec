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

use BlitzPHP\Spec\Fakes\FakeMail;

describe('Fakes / FakeMail, FakeEvent & FakeCache', function () {
    it('enregistre et vérifie les e-mails simulés via fakeMail()', function () {
        $mailer = fakeMail();
        $mailer->assertNothingSent();

        FakeMail::active()?->record([
            'from'    => ['no-reply@blitzphp.com' => 'BlitzPHP'],
            'to'      => ['alice@example.com'],
            'subject' => 'Bienvenue',
            'html'    => '<p>Bonjour</p>',
        ]);

        $mailer
            ->assertSent('alice@example.com', 1)
            ->assertSent(static fn (array $mail): bool => $mail['subject'] === 'Bienvenue')
            ->assertNotSent('bob@example.com')
            ->assertSentCount(1);
    });

    it('enregistre et vérifie les événements simulés via fakeEvents()', function () {
        $events = fakeEvents();
        $events->assertNothingDispatched();

        $events->record('user.registered', null, ['id' => 42]);
        $events->record('user.registered', null, ['id' => 43]);

        $events
            ->assertDispatched('user.registered')
            ->assertDispatched('user.registered', static fn (array $e): bool => $e['argv']['id'] === 42)
            ->assertDispatchedTimes('user.registered', 2)
            ->assertNotDispatched('user.deleted');
    });

    it('gère un dépôt de cache factice via fakeCache()', function () {
        $cache = fakeCache();
        $cache->assertEmpty();

        $cache->set('token', 'xyz');
        $cache
            ->assertHas('token')
            ->assertHasValue('token', 'xyz')
            ->assertMissing('other');

        $cache->delete('token');
        $cache->assertMissing('token')->assertEmpty();
    });
});
