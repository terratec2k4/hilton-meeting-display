<?php

declare(strict_types=1);

namespace HMD\Core\Database;

/**
 * Immutable query result wrapper.
 */
final class QueryResult implements \Countable, \IteratorAggregate
{
    /**
     * @param array<object> $rows
     */
    public function __construct(
        private readonly array $rows = []
    ) {
    }

    /**
     * @return array<object>
     */
    public function all(): array
    {
        return $this->rows;
    }

    public function first(): ?object
    {
        return $this->rows[0] ?? null;
    }

    public function isEmpty(): bool
    {
        return $this->rows === [];
    }

    public function count(): int
    {
        return count($this->rows);
    }

    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->rows);
    }
}
