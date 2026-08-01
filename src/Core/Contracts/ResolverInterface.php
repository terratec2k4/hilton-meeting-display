<?php
declare(strict_types=1);
namespace HMD\Core\Contracts;
interface ResolverInterface { public function resolve(mixed $value): mixed; }
