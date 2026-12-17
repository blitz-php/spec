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

use BlitzPHP\Spec\DataProvider\CasesBuilder;
use Kahlan\Block\Group;

describe('DataProvider / CasesBuilder (PR #422)', function () {
    beforeEach(function () {
        $this->prefix = 'val=';
    });

    withEach([
        'chaîne vide'   => ['', 0],
        'chaîne simple' => ['foo bar', 7],
        'chaîne UTF-8'  => ['éàùç', 4],
    ])->it('calcule la longueur de', function (string $string, int $expectedLength) {
        expect(mb_strlen($string))->toBe($expectedLength);
    });

    withEach(static function (): Generator {
        yield 'unitaire' => [1, 2];
        yield 'dizaine'  => [10, 20];
    })->it('supporte les générateurs', function (int $input, int $expected) {
        expect($input * 2)->toBe($expected);
    });

    withEach([
        'nommé' => ['expected' => 10, 'b' => 4, 'a' => 6],
    ])->it('supporte les arguments nommés PHP 8', function (int $a, int $b, int $expected) {
        expect($a + $b)->toBe($expected);
    });

    withEach([
        'entier simple' => 42,
    ])->it('normalise les valeurs scalaires', function (int $value) {
        expect($value)->toBe(42);
    });

    withEach([
        'lié' => ['ok'],
    ])->it('préserve la liaison $this avec beforeEach', function (string $suffix) {
        expect($this->prefix . $suffix)->toBe('val=ok');
    });

    withEach([
        'statique' => ['static'],
    ])->it('accepte une closure statique', static function (string $value) {
        expect($value)->toBe('static');
    });

    it('n\'ajoute aucun test si le jeu de données est vide', function () {
        $group   = new Group();
        $builder = new CasesBuilder($group, []);
        $builder->it('ne doit pas exister', static function (): void {});

        expect($group->children())->toHaveLength(0);
    });

    it('crée des sous-blocs avec describe() et context()', function () {
        $group = new Group();
        (new CasesBuilder($group, ['cas A' => ['x']]))->describe('sous-groupe', function (string $arg) {
            expect($arg)->toBe('x');
        });
        (new CasesBuilder($group, ['cas B' => ['y']]))->context('sous-contexte', function (string $arg) {
            expect($arg)->toBe('y');
        });

        expect($group->children())->toHaveLength(2);
        expect($group->children()[0]->message())->toBe('sous-groupe cas A');
        expect($group->children()[1]->message())->toBe('sous-contexte cas B');
    });

    it('expose les variantes focus et exclude', function () {
        $group = new Group();
        (new CasesBuilder($group, ['a' => [1]], null, 'focus'))->it('focus');
        (new CasesBuilder($group, ['b' => [2]], null, 'exclude'))->it('exclude');

        expect($group->children()[0]->type())->toBe('focus');
        expect($group->children()[1]->type())->toBe('exclude');
    });
});
