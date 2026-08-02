<?php

declare(strict_types=1);

namespace HMD\Core\Database;

use HMD\Core\Contracts\RepositoryInterface;

/**
 * HMDisplay Platform
 *
 * Base repository for all persistence classes.
 */
abstract class BaseRepository implements RepositoryInterface
{
    protected Connection $connection;

    protected string $table = '';

    protected string $primaryKey = 'id';

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    abstract protected function entityClass(): string;

    public function find(int $id): ?object
    {
        $sql = $this->connection->prepare(
            "SELECT * FROM {$this->connection->prefix()}{$this->table} WHERE {$this->primaryKey} = %d LIMIT 1",
            $id
        );

        $row = $this->connection->getRow($sql);

        return $row ? $this->hydrate($row) : null;
    }

    public function all(): array
    {
        $sql = "SELECT * FROM {$this->connection->prefix()}{$this->table}";
        return array_map([$this, 'hydrate'], $this->connection->getResults($sql));
    }

    public function create(object $entity): int
    {
        return $this->connection->insert(
            $this->connection->prefix() . $this->table,
            $this->extract($entity)
        );
    }

    public function update(object $entity): bool
    {
        $data = $this->extract($entity);
        $id = $data[$this->primaryKey] ?? null;

        if ($id === null) {
            return false;
        }

        unset($data[$this->primaryKey]);

        return $this->connection->update(
            $this->connection->prefix() . $this->table,
            $data,
            [$this->primaryKey => $id]
        );
    }

    public function delete(int $id): bool
    {
        return $this->connection->delete(
            $this->connection->prefix() . $this->table,
            [$this->primaryKey => $id]
        );
    }

    public function exists(int $id): bool
    {
        return $this->find($id) !== null;
    }

    public function count(): int
    {
        return (int)$this->connection->getVar(
            "SELECT COUNT(*) FROM {$this->connection->prefix()}{$this->table}"
        );
    }

    protected function hydrate(object $row): object
    {
        $class = $this->entityClass();

        if (method_exists($class, 'fromRow')) {
            return $class::fromRow($row);
        }

        return new $class($row);
    }

    protected function extract(object $entity): array
    {
        if (method_exists($entity, 'toArray')) {
            return $entity->toArray();
        }

        return get_object_vars($entity);
    }
}
