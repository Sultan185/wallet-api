<?php

namespace Modules\AccessControl\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class LoginAction
{
    /**
     * Login a user and issue a token.
     *
     * @param string $email
     * @param string $password
     * @return array ['user', 'token']
     */
    public function execute(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            throw new InvalidArgumentException('Invalid credentials');
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }
}
