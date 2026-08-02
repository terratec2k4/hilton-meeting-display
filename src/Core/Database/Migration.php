<?php

declare(strict_types=1);

namespace HMD\Core\Database;

/**
 * Base migration class for HMDisplay modules.
 */
abstract class Migration
{
    protected Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    /**
     * Execute the migration.
     */
    final public function run(): bool
    {
        foreach ($this->queries() as $sql) {
            if ($this->connection->query($sql) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * List of SQL statements required by the migration.
     *
     * @return string[]
     */
    abstract protected function queries(): array;

    /**
     * Convenience helper.
     */
    protected function prefix(): string
    {
        return $this->connection->prefix();
    }
}
