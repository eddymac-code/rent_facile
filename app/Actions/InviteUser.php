<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class InviteUser
{
    /** Find or create a login for a manager/tenant and email them a link to set their password. */
    public function handle(string $name, string $email, UserType $type): User
    {
        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $user->type !== $type) {
            throw ValidationException::withMessages([
                'email' => "This email already belongs to a {$user->type->label()} account.",
            ]);
        }

        if ($user === null) {
            $user = new User(['name' => $name, 'email' => $email, 'password' => Str::random(40)]);
            $user->type = $type;
            $user->email_verified_at = now();
            $user->save();
        }

        Password::sendResetLink(['email' => $email]);

        return $user;
    }
}
