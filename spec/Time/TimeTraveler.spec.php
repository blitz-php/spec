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

use BlitzPHP\Spec\Time\TimeTraveler;

describe('Time / TimeTraveler', function () {
    it('gèle le temps puis restaure automatiquement dans une closure', function () {
        $frozen = freezeTime('2026-06-15 10:30:00', function (DateTimeImmutable $now): void {
            expect($now->format('Y-m-d H:i:s'))->toBe('2026-06-15 10:30:00');
            expect(TimeTraveler::now()->format('Y-m-d H:i:s'))->toBe('2026-06-15 10:30:00');
        });

        expect($frozen->format('Y-m-d'))->toBe('2026-06-15');
        expect(TimeTraveler::now()->format('Y-m-d'))->not->toBe('2026-06-15');
    });

    it('avance et recule dans le temps avec travel() et travelBack()', function () {
        freezeTime('2026-01-01 00:00:00');

        travel(5)->days();
        expect(TimeTraveler::now()->format('Y-m-d'))->toBe('2026-01-06');

        travel(2)->hours();
        expect(TimeTraveler::now()->format('Y-m-d H:i:s'))->toBe('2026-01-06 02:00:00');

        travel(-1)->day();
        expect(TimeTraveler::now()->format('Y-m-d H:i:s'))->toBe('2026-01-05 02:00:00');

        travelBack();
        expect(TimeTraveler::now()->format('Y'))->not->toBe('2026-01-05');
    });
});
