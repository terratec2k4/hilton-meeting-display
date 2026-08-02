<?php

declare(strict_types=1);

namespace HMD\Core\Exceptions;

use RuntimeException;
use Throwable;

/**
 * HMDisplay Platform
 *
 * Exception thrown during database migrations.
 */
final class MigrationException extends RuntimeException
{
    public function __construct(
        string $message = 'Migration error.',
        int $code = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public static function alreadyApplied(string $migration): self
    {
        return new self(sprintf(
            'Migration "%s" has already been applied.',
            $migration
        ));
    }

    public static function failed(string $migration, string $reason = ''): self
    {
        $message = sprintf('Migration "%s" failed.', $migration);

        if ($reason !== '') {
            $message .= ' ' . $reason;
        }

        return new self($message);
    }
}
