<?php

namespace Modules\AccessControl\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\AccessControl\Actions\RegisterUserAction;
use Modules\AccessControl\Actions\LoginAction;
use Modules\AccessControl\Http\Requests\RegisterRequest;
use Modules\AccessControl\Http\Requests\LoginRequest;
use Modules\AccessControl\Http\Resources\UserResource;

class AuthController extends Controller
{
    public function __construct(
        private RegisterUserAction $registerAction,
        private LoginAction $loginAction,
    ) {}

    public function register(RegisterRequest $request)
    {
        try {
            $result = $this->registerAction->execute(
                $request->name,
                $request->email,
                $request->password,
            );

            return response()->json([
                'message' => 'User registered successfully',
                'data' => [
                    'user' => new UserResource($result['user']),
                    'token' => $result['token'],
                ],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function login(LoginRequest $request)
    {
        try {
            $result = $this->loginAction->execute(
                $request->email,
                $request->password,
            );

            return response()->json([
                'message' => 'Logged in successfully',
                'data' => [
                    'user' => new UserResource($result['user']),
                    'token' => $result['token'],
                ],
            ], 200);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 401);
        }
    }

    public function logout()
    {
        auth()->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully'], 200);
    }
}
