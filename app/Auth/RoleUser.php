<?php

namespace App\Auth;

use Illuminate\Contracts\Auth\Authenticatable;

class RoleUser implements Authenticatable
{
    /**
     * @var array<string, mixed>
     */
    protected array $attributes;

    public function __construct(array $attributes)
    {
        $this->attributes = $attributes;
    }

    public function getAuthIdentifierName(): string
    {
        return 'identifier';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->attributes['identifier'] ?? null;
    }

    public function getAuthPassword(): ?string
    {
        return $this->attributes['password'] ?? null;
    }

    public function getRememberToken(): ?string
    {
        return $this->attributes['remember_token'] ?? null;
    }

    public function setRememberToken($value): void
    {
        $this->attributes['remember_token'] = $value;
    }

    public function getRememberTokenName(): string
    {
        return 'remember_token';
    }

    public function __get(string $key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    public function __serialize(): array
    {
        return ['attributes' => $this->attributes];
    }

    public function __unserialize(array $data): void
    {
        $this->attributes = $data['attributes'] ?? $data;
    }
}

