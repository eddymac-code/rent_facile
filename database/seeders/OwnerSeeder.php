<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Database\Seeder;

class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('rental.seed_owner');

        if (blank($config['email']) || blank($config['password'])) {
            $this->command?->warn('Set SEED_OWNER_EMAIL and SEED_OWNER_PASSWORD in .env first.');

            return;
        }

        $user = User::query()->firstOrNew(['email' => $config['email']]);

        // Only set the password on creation, so re-running never resets it.
        if (! $user->exists) {
            $user->password = $config['password']; // hashed by the model cast
        }

        $user->name = $config['name'];
        $user->type = UserType::Owner;
        $user->email_verified_at ??= now();
        $user->save();

        $this->command?->info("Owner ready: {$user->email}");
    }
}
