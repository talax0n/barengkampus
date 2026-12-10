<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\Role;
use App\Enums\VehicleType;
use App\Models\DriverProfile;
use App\Models\Faculty;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->userName().'@binus.ac.id',
            'nim' => (string) fake()->unique()->numerify('26########'),
            'faculty_id' => Faculty::factory(),
            'gender' => Gender::Male,
            'phone' => fake()->numerify('08##########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function female(): static
    {
        return $this->state(['gender' => Gender::Female]);
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    public function suspended(): static
    {
        return $this->state(['suspended_at' => now()]);
    }

    public function approvedDriver(VehicleType $type = VehicleType::Motor): static
    {
        return $this->afterCreating(function (User $user) use ($type) {
            DriverProfile::factory()->for($user)->create();
            Vehicle::factory()->for($user)->state(['type' => $type, 'seats' => $type === VehicleType::Motor ? 2 : 5])->create();
        });
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
