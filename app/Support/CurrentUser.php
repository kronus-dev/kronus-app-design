<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The person using the app. Simulated from config until authentication exists.
 */
class CurrentUser
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $name,
        public readonly string $role,
    ) {}

    public static function fromConfig(): self
    {
        $config = config('kronos.current_user');

        return new self(
            id: $config['id'] !== null ? (int) $config['id'] : null,
            name: (string) $config['name'],
            role: (string) $config['role'],
        );
    }

    public function initial(): string
    {
        return Str::upper(Str::substr($this->name, 0, 1));
    }

    public function firstName(): string
    {
        return Str::before($this->name, ' ');
    }
}
