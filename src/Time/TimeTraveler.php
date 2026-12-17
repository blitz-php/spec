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

use Closure;
use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Contrôle du temps pour les tests (façon freezeTime / travel / travelBack de Laravel).
 */
final class TimeTraveler
{
    private static ?DateTimeImmutable $testNow = null;

    /**
     * Retourne l'horodatage courant (gelé si actif, sinon maintenant).
     */
    public static function now(): DateTimeImmutable
    {
        return self::$testNow ?? new DateTimeImmutable('now');
    }

    /**
     * Gèle l'horloge sur une date donnée (ou maintenant). Si un callback est fourni,
     * restaure automatiquement l'horloge après son exécution.
     */
    public static function freeze(DateTimeInterface|string|null $date = null, ?Closure $callback = null): DateTimeImmutable
    {
        $frozen = match (true) {
            $date instanceof DateTimeImmutable => $date,
            $date instanceof DateTimeInterface => DateTimeImmutable::createFromInterface($date),
            is_string($date)                   => new DateTimeImmutable($date),
            default                            => new DateTimeImmutable('now'),
        };

        $previous      = self::$testNow;
        self::$testNow = $frozen;
        self::syncBlitzDate($frozen);

        if ($callback !== null) {
            try {
                $callback($frozen);
            } finally {
                self::$testNow = $previous;
                self::syncBlitzDate($previous);
            }
        }

        return $frozen;
    }

    /**
     * Démarre un déplacement temporel fluide à partir de la valeur donnée.
     */
    public static function travel(int $value): PendingTimeTravel
    {
        return new PendingTimeTravel($value);
    }

    /**
     * Avance (ou recule si négatif) l'horloge de l'intervalle spécifié.
     */
    public static function shift(DateInterval $interval, bool $negative = false): DateTimeImmutable
    {
        $base   = self::now();
        $target = $negative ? $base->sub($interval) : $base->add($interval);

        return self::freeze($target);
    }

    /**
     * Réinitialise l'horloge de test à l'heure réelle.
     */
    public static function travelBack(): void
    {
        self::$testNow = null;
        self::syncBlitzDate(null);
    }

    private static function syncBlitzDate(?DateTimeImmutable $date): void
    {
        $dateClass = 'BlitzPHP\\Utilities\\DateTime\\Date';
        if (class_exists($dateClass)) {
            $dateClass::setTestNow($date);
        }
    }
}
