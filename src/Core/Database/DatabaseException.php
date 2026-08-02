<?php

declare(strict_types=1);

namespace HMD\Core\Database;

use RuntimeException;
use Throwable;

/**
 * HMDisplay Platform
 *
 * Database exception.
 */
final class DatabaseException extends RuntimeException
{
    private ?string $sql = null;

    public function __construct(
        string $message = 'Database error.',
        int $code = 0,
        ?Throwable $previous = null,
        ?string $sql = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->sql = $sql;
    }

    public function sql(): ?string
    {
        return $this->sql;
    }

    public static function queryFailed(
        string $message,
        ?string $sql = null
    ): self {
        return new self($message, 0, null, $sql);
    }
}
