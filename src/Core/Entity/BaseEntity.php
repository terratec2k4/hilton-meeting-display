<?php

declare(strict_types=1);

namespace HMD\Core\Entity;

use HMD\Core\Contracts\EntityInterface;
use JsonSerializable;

/**
 * HMDisplay Platform
 *
 * Base entity.
 */
abstract class BaseEntity implements EntityInterface, JsonSerializable
{
    protected ?int $id = null;

    public function __construct(array|object $data = [])
    {
        foreach ((array)$data as $key => $value) {
            if (property_exists($this, (string)$key)) {
                $this->{$key} = $value;
            }
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): static
    {
        $this->id = $id;
        return $this;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public static function fromRow(object $row): static
    {
        return new static($row);
    }

    public function fill(array $data): static
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
        return $this;
    }
}
