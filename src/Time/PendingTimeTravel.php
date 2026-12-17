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

namespace BlitzPHP\Spec\Time;

use DateInterval;
use DateTimeImmutable;

/**
 * Constructeur fluide pour TimeTraveler::travel($value).
 */
class PendingTimeTravel
{
    public function __construct(
        private int $value,
    ) {
    }

    public function second(): DateTimeImmutable
    {
        return $this->seconds();
    }

    public function seconds(): DateTimeImmutable
    {
        return $this->apply('S', true);
    }

    public function minute(): DateTimeImmutable
    {
        return $this->minutes();
    }

    public function minutes(): DateTimeImmutable
    {
        return $this->apply('M', true);
    }

    public function hour(): DateTimeImmutable
    {
        return $this->hours();
    }

    public function hours(): DateTimeImmutable
    {
        return $this->apply('H', true);
    }

    public function day(): DateTimeImmutable
    {
        return $this->days();
    }

    public function days(): DateTimeImmutable
    {
        return $this->apply('D', false);
    }

    public function week(): DateTimeImmutable
    {
        return $this->weeks();
    }

    public function weeks(): DateTimeImmutable
    {
        $days = abs($this->value) * 7;

        return TimeTraveler::shift(new DateInterval("P{$days}D"), $this->value < 0);
    }

    public function month(): DateTimeImmutable
    {
        return $this->months();
    }

    public function months(): DateTimeImmutable
    {
        return $this->apply('M', false);
    }

    public function year(): DateTimeImmutable
    {
        return $this->years();
    }

    public function years(): DateTimeImmutable
    {
        return $this->apply('Y', false);
    }

    public function back(): void
    {
        TimeTraveler::travelBack();
    }

    private function apply(string $unit, bool $isTime): DateTimeImmutable
    {
        $amount   = abs($this->value);
        $spec     = $isTime ? "PT{$amount}{$unit}" : "P{$amount}{$unit}";
        $interval = new DateInterval($spec);

        return TimeTraveler::shift($interval, $this->value < 0);
    }
}
