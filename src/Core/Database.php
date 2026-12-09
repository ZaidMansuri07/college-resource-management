<?php
namespace App\Core;

use PDO;
use Throwable;

/**
 * Single shared database connection (Singleton pattern) with small helpers for prepared statements.
 * Every query in the application goes through prepared statements, so user input never becomes SQL.
 */
final class Database
{
    private static ?Database $instance = null;
    /** @var array{host:string,name:string,user:string,pass:string} */
    private static array $config = ['host' => 'localhost', 'name' => '', 'user' => 'root', 'pass' => ''];

    private PDO $pdo;

    private function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Set the connection details used the first time instance() is called. */
    public static function configure(string $host, string $name, string $user, string $pass): void
    {
        self::$config = ['host' => $host, 'name' => $name, 'user' => $user, 'pass' => $pass];
        self::$instance = null;
    }

    /** Use an existing PDO connection (used by the automated tests to point at a test database). */
    public static function useConnection(PDO $pdo): void
    {
        self::$instance = new self($pdo);
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            $c = self::$config;
            $pdo = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['name'] . ';charset=utf8mb4', $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $offset = date('P');                       // keep MySQL NOW() in step with PHP's time zone
            $pdo->exec("SET time_zone = " . $pdo->quote($offset));
            self::$instance = new self($pdo);
        }
        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /** @return array<int, array<string, mixed>> every row */
    public function all(string $sql, array $params = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** @return array<string, mixed>|null the first row, or null */
    public function one(string $sql, array $params = []): ?array
    {
        $rows = $this->all($sql, $params);
        return $rows[0] ?? null;
    }

    /** @return mixed the first column of the first row, or null */
    public function value(string $sql, array $params = [])
    {
        $row = $this->one($sql, $params);
        return $row === null ? null : array_values($row)[0];
    }

    /** Run INSERT / UPDATE / DELETE and return the number of affected rows. */
    public function run(string $sql, array $params = []): int
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->rowCount();
    }

    /** Run an INSERT and return the new id. */
    public function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);
        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Run $work inside a transaction: commit if it returns, roll back if it throws.
     * @template T
     * @param callable(self): T $work
     * @return T
     */
    public function transaction(callable $work)
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work($this);
            $this->pdo->commit();
            return $result;
        } catch (Throwable $ex) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $ex;
        }
    }
}
