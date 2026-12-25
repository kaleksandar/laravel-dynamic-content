<?php

namespace DynamicContent\FieldTypes;

use DynamicContent\Support\SchemaGuard;
use InvalidArgumentException;

class FieldTypeRegistry
{
    /** @var array<string, FieldType> */
    protected array $types = [];

    /**
     * @param  FieldType|class-string<FieldType>  $type
     */
    public function register(FieldType|string $type): static
    {
        $instance = is_string($type) ? app($type) : $type;

        if (! $instance instanceof FieldType) {
            throw new InvalidArgumentException('Field types must extend '.FieldType::class.'.');
        }

        SchemaGuard::ensureFieldTypeIsAllowed($instance::class);

        $this->types[$instance->key()] = $instance;

        return $this;
    }

    public function has(string $key): bool
    {
        return isset($this->types[$key]);
    }

    public function get(string $key): FieldType
    {
        return $this->types[$key]
            ?? throw new InvalidArgumentException("Unknown field type [{$key}].");
    }

    /** @return array<string, FieldType> */
    public function all(): array
    {
        return $this->types;
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->types);
    }

    /** @return list<array<string, mixed>> */
    public function toArray(): array
    {
        return array_values(array_map(fn (FieldType $type) => $type->toArray(), $this->types));
    }
}
