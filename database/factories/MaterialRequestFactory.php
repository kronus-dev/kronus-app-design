<?php

namespace Database\Factories;

use App\Enums\MaterialRequestStatus;
use App\Models\MaterialRequest;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaterialRequest>
 */
class MaterialRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => null,
            'requested_by_user_id' => null,
            'requested_by_name' => 'Aníbal Lourenço',
            'site_id' => Site::factory(),
            'site_name' => fn (array $attributes) => Site::find($attributes['site_id'])?->name ?? '',
            'delivery_address' => fn (array $attributes) => Site::find($attributes['site_id'])?->address ?? '',
            'status' => MaterialRequestStatus::Draft,
            'notes' => null,
            'requested_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => MaterialRequestStatus::Draft, 'reference' => null, 'requested_at' => null]);
    }

    /** A sent order in the given status, with a unique reference. */
    public function status(MaterialRequestStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'reference' => sprintf('REQ-%d-%04d', now()->year, fake()->unique()->numberBetween(1, 9999)),
            'requested_at' => now()->subMinutes(fake()->numberBetween(5, 600)),
        ]);
    }

    public function requested(): static
    {
        return $this->status(MaterialRequestStatus::Requested);
    }

    public function processing(): static
    {
        return $this->status(MaterialRequestStatus::Processing);
    }

    public function processed(): static
    {
        return $this->status(MaterialRequestStatus::Processed);
    }

    public function delivered(): static
    {
        return $this->status(MaterialRequestStatus::Delivered);
    }
}
