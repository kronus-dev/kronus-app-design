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

    /** "Aníbal Lourenço" → "AL", "Marta" → "M" (first and last name). */
    public function initials(): string
    {
        $names = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
        $first = Str::substr($names[0], 0, 1);
        $last = count($names) > 1 ? Str::substr(end($names), 0, 1) : '';

        return Str::upper($first.$last);
    }

    public function firstName(): string
    {
        return Str::before($this->name, ' ');
    }
}
