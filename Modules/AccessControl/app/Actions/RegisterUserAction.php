<?php

namespace Modules\AccessControl\Actions;

use App\Models\User;
use Modules\Wallet\Models\Wallet;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RegisterUserAction
{
    /**
     * Register a new user and create a wallet.
     *
     * @param string $name
     * @param string $email
     * @param string $password
     * @return array ['user', 'wallet', 'token']
     */
    public function execute(string $name, string $email, string $password): array
    {
        if (User::where('email', $email)->exists()) {
            throw new InvalidArgumentException('Email already registered');
        }

        return DB::transaction(function () use ($name, $email, $password) {
            // Create user
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ]);

            // Create wallet for user
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
                'currency' => 'USD',
            ]);

            // Create token
            $token = $user->createToken('auth_token')->plainTextToken;

            return [
                'user' => $user,
                'wallet' => $wallet,
                'token' => $token,
            ];
        });
    }
}
