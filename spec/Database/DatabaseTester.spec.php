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

describe('Database / DatabaseTester', function () {
    beforeAll(function () {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL, deleted_at TEXT NULL)');
    });

    beforeEach(function () {
        $this->db = database($this->pdo)->useTransactions();
    });

    it('vérifie la présence, le comptage et les soft-deletes puis annule en afterEach', function () {
        $stmt = $this->pdo->prepare('INSERT INTO users (name, email, deleted_at) VALUES (?, ?, ?)');
        $stmt->execute(['Alice', 'alice@example.com', null]);
        $stmt->execute(['Bob', 'bob@example.com', '2026-01-01 00:00:00']);

        $this->db
            ->assertDatabaseCount('users', 2)
            ->assertDatabaseHas('users', ['name' => 'Alice', 'deleted_at' => null])
            ->assertDatabaseMissing('users', ['email' => 'nobody@example.com'])
            ->assertNotSoftDeleted('users', ['name' => 'Alice'])
            ->assertSoftDeleted('users', ['name' => 'Bob']);
    });

    it('démarre le test suivant avec une table vide grâce au rollback automatique', function () {
        $this->db->assertDatabaseEmpty('users');
    });
});
