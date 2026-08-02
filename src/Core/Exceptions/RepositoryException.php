<?php

declare(strict_types=1);

namespace HMD\Core\Exceptions;

use RuntimeException;
use Throwable;

/**
 * HMDisplay Platform
 *
 * Exception thrown by repositories.
 */
final class RepositoryException extends RuntimeException
{
    public function __construct(
        string $message = 'Repository error.',
        int $code = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }

    public static function entityNotFound(string $entity, int|string $id): self
    {
        return new self(sprintf('%s "%s" not found.', $entity, (string)$id));
    }

    public static function invalidEntity(string $entity): self
    {
        return new self(sprintf('Invalid entity: %s.', $entity));
    }

    public static function persistenceFailed(string $message): self
    {
        return new self($message);
    }
}
