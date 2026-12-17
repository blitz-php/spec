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

interface SpecGatewayInterface
{
    public function charge(int $amount): bool;
}

describe('Mocking / MockeryBridge', function () {
    it('crée et vérifie un mock via mock()', function () {
        $gateway = mock(SpecGatewayInterface::class);
        $gateway->shouldReceive('charge')->once()->with(1500)->andReturn(true);

        expect($gateway->charge(1500))->toBe(true);
    });

    it('enregistre les appels sur un spy via spy()', function () {
        $gateway = spy(SpecGatewayInterface::class);
        $gateway->charge(500);

        $gateway->shouldHaveReceived('charge')->once()->with(500);
        expect(true)->toBe(true);
    });
});
