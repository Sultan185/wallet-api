<?php

use App\Models\User;
use Modules\Wallet\Models\Wallet;
use Modules\AccessControl\Actions\RegisterUserAction;
use Modules\AccessControl\Actions\LoginAction;

test('user can register', function () {
    $registerAction = app(RegisterUserAction::class);

    $result = $registerAction->execute(
        'John Doe',
        'john@example.com',
        'password123'
    );

    expect($result)->toHaveKeys(['user', 'wallet', 'token']);
    expect($result['user'])->toBeInstanceOf(User::class);
    expect($result['user']->email)->toBe('john@example.com');
    expect($result['wallet'])->toBeInstanceOf(Wallet::class);
    expect($result['wallet']->balance)->toBe('0.00');
    expect($result['token'])->toBeString();
});

test('register fails with duplicate email', function () {
    User::factory()->create(['email' => 'john@example.com']);

    $registerAction = app(RegisterUserAction::class);

    expect(function () use ($registerAction) {
        $registerAction->execute(
            'Another John',
            'john@example.com',
            'password123'
        );
    })->toThrow(InvalidArgumentException::class);
});

test('user can login', function () {
    $user = User::factory()->create([
        'email' => 'john@example.com',
        'password' => bcrypt('password123'),
    ]);

    $loginAction = app(LoginAction::class);

    $result = $loginAction->execute('john@example.com', 'password123');

    expect($result)->toHaveKeys(['user', 'token']);
    expect($result['user']->id)->toBe($user->id);
    expect($result['token'])->toBeString();
});

test('login fails with invalid credentials', function () {
    User::factory()->create([
        'email' => 'john@example.com',
        'password' => bcrypt('password123'),
    ]);

    $loginAction = app(LoginAction::class);

    expect(function () use ($loginAction) {
        $loginAction->execute('john@example.com', 'wrongpassword');
    })->toThrow(InvalidArgumentException::class);
});

test('login fails with non-existent user', function () {
    $loginAction = app(LoginAction::class);

    expect(function () use ($loginAction) {
        $loginAction->execute('nonexistent@example.com', 'password123');
    })->toThrow(InvalidArgumentException::class);
});
