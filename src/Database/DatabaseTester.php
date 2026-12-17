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

namespace BlitzPHP\Spec\Database;

use InvalidArgumentException;
use Kahlan\Block\Group;
use Kahlan\Block\Specification;
use Kahlan\Suite;
use PDO;
use RuntimeException;

use function Kahlan\expect;

/**
 * Assistant de tests fonctionnels pour base de données (PDO natif et BlitzPHP\Database).
 */
class DatabaseTester
{
    /**
     * @var array<string, bool>
     */
    private static array $registeredRollbacks = [];

    private mixed $connection;
    private mixed $manager = null;

    public function __construct(mixed $connection = null)
    {
        $this->connection = $this->resolveConnection($connection);
    }

    public function connection(): mixed
    {
        return $this->connection;
    }

    public function beginTransaction(): static
    {
        if ($this->connection instanceof PDO) {
            if (! $this->connection->inTransaction()) {
                $this->connection->beginTransaction();
            }

            return $this;
        }

        $this->connection->beginTransaction();

        return $this;
    }

    public function rollback(): static
    {
        $conn = $this->connection;

        if ($conn instanceof PDO) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            return $this;
        }

        if (method_exists($conn, 'rollback')) {
            $conn->rollback();
        }

        return $this;
    }

    /**
     * Démarre une transaction (ou configure beforeEach/afterEach dans un Group) avec rollback automatique.
     */
    public function useTransactions(): static
    {
        $suite  = Suite::current();
        $tester = $this;

        if ($suite instanceof Group) {
            $suite->beforeEach(function () use ($tester): void {
                $tester->beginTransaction();
            });
            $suite->afterEach(function () use ($tester): void {
                $tester->rollback();
            });

            return $this;
        }

        $this->beginTransaction();

        if ($suite instanceof Specification) {
            $group = $suite->parent();
            if ($group instanceof Group && is_object($this->connection)) {
                $key = spl_object_id($group) . ':' . spl_object_id($this->connection);
                if (! isset(self::$registeredRollbacks[$key])) {
                    self::$registeredRollbacks[$key] = true;
                    $group->afterEach(function () use ($tester): void {
                        $tester->rollback();
                    });
                }
            }
        }

        return $this;
    }

    /**
     * Exécute les migrations BlitzPHP pour le groupe donné.
     *
     * @param array<string, list<string>>|null $namespaces
     */
    public function migrate(string $group = 'testing', ?array $namespaces = null): static
    {
        $runner = $this->createMigrationRunner($group, $namespaces);
        $runner->latest($group);

        return $this;
    }

    /**
     * Réinitialise et ré-exécute les migrations BlitzPHP.
     *
     * @param array<string, list<string>>|null $namespaces
     */
    public function refreshDatabase(string $group = 'testing', ?array $namespaces = null): static
    {
        $runner = $this->createMigrationRunner($group, $namespaces);
        $runner->refresh($group);

        return $this;
    }

    /**
     * Exécute un Seeder BlitzPHP.
     */
    public function seed(object|string $seeder): static
    {
        $instance = is_string($seeder) ? new $seeder($this->connection) : $seeder;

        if (method_exists($instance, 'setSilent')) {
            $instance->setSilent(true);
        }

        if (method_exists($instance, 'execute')) {
            $instance->execute();
        } elseif (method_exists($instance, 'run')) {
            $instance->run();
        }

        return $this;
    }

    // -------------------------------------------------------------------------
    // Assertions
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $criteria
     */
    public function assertDatabaseHas(string $table, array $criteria): static
    {
        expect($this->countRows($table, $criteria))->toBeGreaterThan(0);

        return $this;
    }

    /**
     * @param array<string, mixed> $criteria
     */
    public function assertDatabaseMissing(string $table, array $criteria): static
    {
        expect($this->countRows($table, $criteria))->toBe(0);

        return $this;
    }

    /**
     * @param array<string, mixed> $criteria
     */
    public function assertDatabaseCount(string $table, int $expected, array $criteria = []): static
    {
        expect($this->countRows($table, $criteria))->toBe($expected);

        return $this;
    }

    public function assertDatabaseEmpty(string $table): static
    {
        return $this->assertDatabaseCount($table, 0);
    }

    /**
     * @param array<string, mixed> $criteria
     */
    public function assertSoftDeleted(string $table, array $criteria, string $deletedAtColumn = 'deleted_at'): static
    {
        [$whereSql, $params] = $this->buildWhere($criteria);
        $col                 = $this->quoteIdentifier($deletedAtColumn);
        $extra               = $whereSql === '' ? " WHERE {$col} IS NOT NULL" : "{$whereSql} AND {$col} IS NOT NULL";

        expect($this->executeCount($table, $extra, $params))->toBeGreaterThan(0);

        return $this;
    }

    /**
     * @param array<string, mixed> $criteria
     */
    public function assertNotSoftDeleted(string $table, array $criteria, string $deletedAtColumn = 'deleted_at'): static
    {
        [$whereSql, $params] = $this->buildWhere($criteria);
        $col                 = $this->quoteIdentifier($deletedAtColumn);
        $extra               = $whereSql === '' ? " WHERE {$col} IS NULL" : "{$whereSql} AND {$col} IS NULL";

        expect($this->executeCount($table, $extra, $params))->toBeGreaterThan(0);

        return $this;
    }

    /**
     * @param array<string, mixed> $criteria
     */
    public function countRows(string $table, array $criteria = []): int
    {
        [$whereSql, $params] = $this->buildWhere($criteria);

        return $this->executeCount($table, $whereSql, $params);
    }

    /**
     * @param list<mixed> $params
     */
    private function executeCount(string $table, string $whereSql, array $params): int
    {
        $sql = 'SELECT COUNT(*) AS aggregate FROM ' . $this->quoteIdentifier($table) . $whereSql;

        if ($this->connection instanceof PDO) {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);

            return (int) $stmt->fetchColumn();
        }

        if (is_object($this->connection) && method_exists($this->connection, 'getPdo')) {
            $pdo = $this->connection->getPdo();
            if ($pdo instanceof PDO) {
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                return (int) $stmt->fetchColumn();
            }
        }

        if (is_object($this->connection) && method_exists($this->connection, 'query')) {
            $result = $this->connection->query($sql, $params);
            if (is_object($result) && method_exists($result, 'first')) {
                $row = $result->first();

                return (int) (is_object($row) ? ($row->aggregate ?? 0) : ($row['aggregate'] ?? 0));
            }
        }

        throw new RuntimeException('Type de connexion base de données non supporté par DatabaseTester.');
    }

    /**
     * @param array<string, mixed> $criteria
     *
     * @return array{0: string, 1: list<mixed>}
     */
    private function buildWhere(array $criteria): array
    {
        if ($criteria === []) {
            return ['', []];
        }

        $clauses = [];
        $params  = [];

        foreach ($criteria as $column => $value) {
            $quoted = $this->quoteIdentifier((string) $column);
            if ($value === null) {
                $clauses[] = "{$quoted} IS NULL";
            } else {
                $clauses[] = "{$quoted} = ?";
                $params[]  = $value;
            }
        }

        return [' WHERE ' . implode(' AND ', $clauses), $params];
    }

    private function quoteIdentifier(string $identifier): string
    {
        $parts = explode('.', $identifier);
        $clean = array_map(static function (string $part): string {
            if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $part)) {
                throw new InvalidArgumentException("Identifiant SQL invalide : {$part}");
            }

            return $part;
        }, $parts);

        return implode('.', $clean);
    }

    private function resolveConnection(mixed $connection): mixed
    {
        if ($connection instanceof PDO) {
            return $connection;
        }

        if (is_object($connection) && method_exists($connection, 'activeConnection')) {
            $this->manager = $connection;

            return $connection->activeConnection() ?? $connection->connect();
        }

        if (is_object($connection)) {
            return $connection;
        }

        if (is_string($connection) && function_exists('service')) {
            $manager       = service('dbManager');
            $this->manager = $manager;

            return $manager->connect($connection);
        }

        if ($connection === null && function_exists('service')) {
            $manager       = service('dbManager');
            $this->manager = $manager;

            return $manager->activeConnection() ?? $manager->connect('testing');
        }

        throw new RuntimeException('Aucune connexion base de données fournie. Passez un PDO ou une connexion BlitzPHP à database($connection).');
    }

    /**
     * @param array<string, list<string>>|null $namespaces
     */
    private function createMigrationRunner(string $group, ?array $namespaces): object
    {
        if (! class_exists('BlitzPHP\\Database\\Migration\\Runner')) {
            throw new RuntimeException('Le package blitz-php/database est requis pour exécuter les migrations.');
        }

        $manager = $this->manager;
        if ($manager === null && function_exists('service')) {
            $manager = service('dbManager');
        }

        if ($namespaces === null) {
            $appPath        = defined('APP_PATH') ? APP_PATH : '';
            $appNs          = defined('APP_NAMESPACE') ? APP_NAMESPACE : 'App';
            $migrationFiles = $appPath !== '' ? (glob($appPath . 'Database/Migrations/*.php') ?: []) : [];
            $namespaces     = [$appNs => $migrationFiles];
        }

        $config = function_exists('config') ? array_merge((array) config('migrations', []), ['enabled' => true]) : ['enabled' => true];

        $runnerClass = 'BlitzPHP\\Database\\Migration\\Runner';

        return new $runnerClass($manager, $group, $namespaces, $config);
    }
}
