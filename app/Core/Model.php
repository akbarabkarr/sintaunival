<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

/**
 * Model dasar. Seluruh operasi memakai prepared statement dari Database.
 * Kolom yang boleh ditulis dibatasi oleh properti $fillable pada model turunan.
 */
abstract class Model
{
    protected string $table = '';

    protected string $primaryKey = 'id';

    /** @var array<int, string> */
    protected array $fillable = [];

    protected bool $timestamps = true;

    protected Database $db;

    public function __construct()
    {
        $this->db = Database::instance();
    }

    public function table(): string
    {
        return $this->table;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(?string $orderBy = null): array
    {
        $sql = "SELECT * FROM `{$this->table}`";

        if ($orderBy !== null) {
            $sql .= ' ORDER BY ' . $this->safeOrderBy($orderBy);
        }

        return $this->db->select($sql);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int|string $id): ?array
    {
        return $this->db->selectOne(
            "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = ? LIMIT 1",
            [$id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBy(string $column, mixed $value): ?array
    {
        $this->assertColumn($column);

        return $this->db->selectOne(
            "SELECT * FROM `{$this->table}` WHERE `{$column}` = ? LIMIT 1",
            [$value]
        );
    }

    /**
     * @param array<string, mixed> $conditions
     * @return array<int, array<string, mixed>>
     */
    public function where(
        array $conditions = [],
        ?string $orderBy = null,
        ?int $limit = null,
        int $offset = 0
    ): array {
        $sql = "SELECT * FROM `{$this->table}`";
        $parameters = [];

        if ($conditions !== []) {
            $clauses = [];
            foreach ($conditions as $column => $value) {
                $this->assertColumn($column);
                $clauses[] = "`{$column}` = ?";
                $parameters[] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        if ($orderBy !== null) {
            $sql .= ' ORDER BY ' . $this->safeOrderBy($orderBy);
        }

        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);
        }

        return $this->db->select($sql, $parameters);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $data = $this->filterFillable($data);

        if ($this->timestamps) {
            $now = date('Y-m-d H:i:s');
            $data['created_at'] = $data['created_at'] ?? $now;
            $data['updated_at'] = $data['updated_at'] ?? $now;
        }

        return $this->db->insert($this->table, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int|string $id, array $data): bool
    {
        $data = $this->filterFillable($data);

        if ($data === []) {
            return false;
        }

        if ($this->timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        $sets = [];
        foreach (array_keys($data) as $column) {
            $this->assertColumn($column);
            $sets[] = "`{$column}` = ?";
        }

        $parameters = array_values($data);
        $parameters[] = $id;

        return $this->db->execute(
            "UPDATE `{$this->table}` SET " . implode(', ', $sets) . " WHERE `{$this->primaryKey}` = ?",
            $parameters
        );
    }

    public function delete(int|string $id): bool
    {
        return $this->db->execute(
            "DELETE FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?",
            [$id]
        );
    }

    /**
     * @param array<string, mixed> $conditions
     */
    public function count(array $conditions = []): int
    {
        $sql = "SELECT COUNT(*) AS total FROM `{$this->table}`";
        $parameters = [];

        if ($conditions !== []) {
            $clauses = [];
            foreach ($conditions as $column => $value) {
                $this->assertColumn($column);
                $clauses[] = "`{$column}` = ?";
                $parameters[] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $row = $this->db->selectOne($sql, $parameters);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param array<string, mixed> $conditions
     * @return array{data: array<int, array<string, mixed>>, total: int, per_page: int, current_page: int, last_page: int}
     */
    public function paginate(
        int $page = 1,
        int $perPage = 15,
        array $conditions = [],
        ?string $orderBy = null
    ): array {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $total = $this->count($conditions);

        return [
            'data' => $this->where(
                $conditions,
                $orderBy ?? "{$this->primaryKey} DESC",
                $perPage,
                ($page - 1) * $perPage
            ),
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function filterFillable(array $data): array
    {
        if ($this->fillable === []) {
            return $data;
        }

        return array_intersect_key($data, array_flip($this->fillable));
    }

    protected function assertColumn(string $column): void
    {
        if (preg_match('/^[A-Za-z0-9_]+$/', $column) !== 1) {
            throw new InvalidArgumentException('Nama kolom tidak valid.');
        }
    }

    protected function safeOrderBy(string $orderBy): string
    {
        $orderBy = trim($orderBy);

        if (preg_match('/^[A-Za-z0-9_]+(\.[A-Za-z0-9_]+)?(\s+(ASC|DESC))?$/i', $orderBy) !== 1) {
            throw new InvalidArgumentException('Klausa ORDER BY tidak valid.');
        }

        return $orderBy;
    }
}
