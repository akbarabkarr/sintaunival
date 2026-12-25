<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use Throwable;

/**
 * Koneksi PDO tunggal (lazy) beserta helper query yang selalu
 * menggunakan prepared statement.
 */
final class Database
{
    private static ?self $instance = null;

    private PDO $pdo;

    /** @var array<string, mixed> */
    private array $config;

    private function __construct(array $config)
    {
        $this->config = $config;

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            (string) ($config['driver'] ?? 'mysql'),
            (string) ($config['host'] ?? '127.0.0.1'),
            (int) ($config['port'] ?? 3306),
            (string) ($config['database'] ?? ''),
            (string) ($config['charset'] ?? 'utf8mb4')
        );

        $options = $config['options'] ?? [];
        $defaults = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];

        try {
            $this->pdo = new PDO(
                $dsn,
                (string) ($config['username'] ?? ''),
                (string) ($config['password'] ?? ''),
                $options + $defaults
            );
        } catch (PDOException $exception) {
            throw new PDOException(
                'Koneksi database gagal. Periksa konfigurasi pada berkas .env.',
                (int) $exception->getCode()
            );
        }
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            $config = Application::config('database');

            if (!is_array($config)) {
                throw new PDOException('Konfigurasi database belum tersedia.');
            }

            self::$instance = new self($config);
        }

        return self::$instance;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    /**
     * @param array<int|string, mixed> $parameters
     */
    public function query(string $sql, array $parameters = []): \PDOStatement
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return $statement;
    }

    /**
     * @param array<int|string, mixed> $parameters
     * @return array<int, array<string, mixed>>
     */
    public function select(string $sql, array $parameters = []): array
    {
        return $this->query($sql, $parameters)->fetchAll();
    }

    /**
     * @param array<int|string, mixed> $parameters
     * @return array<string, mixed>|null
     */
    public function selectOne(string $sql, array $parameters = []): ?array
    {
        $row = $this->query($sql, $parameters)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function insert(string $table, array $data): int
    {
        $this->assertIdentifier($table);

        if ($data === []) {
            throw new \InvalidArgumentException('Data insert tidak boleh kosong.');
        }

        $columns = array_keys($data);

        foreach ($columns as $column) {
            $this->assertIdentifier($column);
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $wrapped = '`' . implode('`, `', $columns) . '`';

        $this->query(
            "INSERT INTO `{$table}` ({$wrapped}) VALUES ({$placeholders})",
            array_values($data)
        );

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<int|string, mixed> $parameters
     */
    public function execute(string $sql, array $parameters = []): bool
    {
        $this->query($sql, $parameters);

        return true;
    }

    /**
     * Menjalankan callback dalam transaksi database.
     */
    public function transaction(callable $callback): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $result = $callback($this);
            $this->pdo->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function assertIdentifier(string $identifier): void
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $identifier) !== 1) {
            throw new \InvalidArgumentException('Nama tabel atau kolom tidak valid.');
        }
    }
}
