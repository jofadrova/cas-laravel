<?php

namespace Database\Factories\Correspondencia;

use App\Correspondencia\Models\Office;
use App\Correspondencia\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    public function configure(): static
    {
        return $this->afterCreating(function (User $profile): void {
            $account = $profile->scasAccount ?? \App\Models\User::create([
                'username' => 'test-'.$profile->id,
                'name' => $profile->name,
                'email' => 'test-'.$profile->id.'@scas.test',
                'password' => 'password', 'estado' => 'ACTIVO',
            ]);
            $profile->update(['scas_user_id' => $account->id]);
            if ($profile->getRawOriginal('is_admin')) {
                $account->givePermissionTo('correspondencia.administrar');
            }
            $profile->unsetRelation('scasAccount');
        });
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'office_id' => Office::factory(),
            'username' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'rubric' => mb_strtoupper(fake()->lexify('???')),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'active' => true,
            'is_admin' => false,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
