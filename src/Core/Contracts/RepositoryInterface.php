<?php
declare(strict_types=1);
namespace HMD\Core\Contracts;
interface RepositoryInterface {
    public function find(int $id): ?object;
    public function create(object $entity): int;
    public function update(object $entity): bool;
    public function delete(int $id): bool;
    public function all(): array;
}
