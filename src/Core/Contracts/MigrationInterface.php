<?php
declare(strict_types=1);
namespace HMD\Core\Contracts;
interface MigrationInterface {
    public function run(): void;
    public function migrate(): void;
}
