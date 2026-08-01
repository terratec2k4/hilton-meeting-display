<?php
declare(strict_types=1);
namespace HMD\Core\Contracts;
interface GeneratorInterface { public function generate(mixed $input): mixed; }
