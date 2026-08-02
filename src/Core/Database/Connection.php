<?php

declare(strict_types=1);

namespace HMD\Core\Database;

use wpdb;

final class Connection
{
    private wpdb $db;

    public function __construct(?wpdb $db = null)
    {
        global $wpdb;
        $this->db = $db ?? $wpdb;
    }

    public function instance(): wpdb
    {
        return $this->db;
    }

    public function prefix(): string
    {
        return $this->db->prefix;
    }

    public function prepare(string $query, mixed ...$args): string
    {
        return $this->db->prepare($query, ...$args);
    }

    public function query(string $query): int|false
    {
        return $this->db->query($query);
    }

    public function getRow(string $query): ?object
    {
        return $this->db->get_row($query);
    }

    public function getResults(string $query): array
    {
        return $this->db->get_results($query);
    }

    public function getVar(string $query): mixed
    {
        return $this->db->get_var($query);
    }

    public function insert(string $table, array $data, array $format = []): int
    {
        $result = $this->db->insert($table, $data, $format);
        return $result === false ? 0 : (int)$this->db->insert_id;
    }

    public function update(
        string $table,
        array $data,
        array $where,
        array $format = [],
        array $whereFormat = []
    ): bool {
        return $this->db->update($table, $data, $where, $format, $whereFormat) !== false;
    }

    public function delete(
        string $table,
        array $where,
        array $whereFormat = []
    ): bool {
        return $this->db->delete($table, $where, $whereFormat) !== false;
    }

    public function lastInsertId(): int
    {
        return (int)$this->db->insert_id;
    }

    public function lastError(): string
    {
        return (string)$this->db->last_error;
    }

    public function lastQuery(): string
    {
        return (string)$this->db->last_query;
    }

    public function rowsAffected(): int
    {
        return (int)$this->db->rows_affected;
    }
}
