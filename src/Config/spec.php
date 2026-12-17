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

use Kahlan\Cli\Kahlan;

return [
    /**
     * --------------------------------------------------------------------
     * Répertoires des spécifications (--spec)
     * --------------------------------------------------------------------
     *
     * Liste des dossiers ou fichiers de tests analysés par défaut par `spec`
     * et `php klinge test`. Les chemins relatifs sont résolus depuis la racine.
     */
    'paths' => ['spec'],

    /**
     * --------------------------------------------------------------------
     * Code source couvert (--src)
     * --------------------------------------------------------------------
     *
     * Répertoires de votre code applicatif surveillés par Kahlan (interception
     * JIT et rapport de couverture de code `--coverage`).
     */
    'src' => ['app'],

    /**
     * --------------------------------------------------------------------
     * Fichier d'amorçage (bootstrap)
     * --------------------------------------------------------------------
     *
     * Script chargé avant l'exécution des tests (ex: `spec/bootstrap.php`).
     * Définissez `null` pour désactiver le chargement automatique.
     */
    'bootstrap' => 'spec/bootstrap.php',

    /**
     * --------------------------------------------------------------------
     * Suites de tests (--testsuite)
     * --------------------------------------------------------------------
     *
     * Associe un nom de suite (utilisable avec `php klinge test --testsuite=`)
     * au répertoire ou fichier correspondant.
     */
    'suites' => [
        'unit'    => 'spec/Unit',
        'feature' => 'spec/Feature',
    ],

    /**
     * --------------------------------------------------------------------
     * Reporter par défaut (--reporter)
     * --------------------------------------------------------------------
     *
     * Format d'affichage des résultats : `dot`, `verbose`, `tree`, `bar`, `tap`.
     */
    'reporter' => 'dot',

    /**
     * --------------------------------------------------------------------
     * Arrêt au premier échec (fail-fast)
     * --------------------------------------------------------------------
     *
     * Active `--ff=1` par défaut afin d'interrompre la suite dès le premier échec.
     */
    'fail_fast' => true,

    /**
     * --------------------------------------------------------------------
     * Personnalisation avancée de Kahlan
     * --------------------------------------------------------------------
     *
     * Closure recevant directement l'instance `\Kahlan\Cli\Kahlan` après
     * l'application des options ci-dessus (`Filters::apply`, reporters,
     * `commandLine()`, etc.).
     */
    'build' => static function (Kahlan $kahlan): void {
        // $kahlan->reporters()->add('custom', ...);
    },
];
