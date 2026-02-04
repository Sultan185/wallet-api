<?php

use App\Models\User;
use Modules\Wallet\Models\Wallet;
use Modules\Wallet\Models\Transaction;
use Modules\Wallet\Actions\DepositAction;

test('user can deposit funds', function () {
    $user = User::factory()->create();
    $wallet = Wallet::factory()->create(['user_id' => $user->id, 'balance' => 0]);

    $depositAction = app(DepositAction::class);
    $transaction = $depositAction->execute($wallet, 100, 'Test deposit');

    expect($transaction)->toBeInstanceOf(Transaction::class);
    expect($transaction->type)->toBe('deposit');
    expect($transaction->status)->toBe('completed');
    expect($transaction->amount)->toBe('100.00');
    expect($wallet->fresh()->balance)->toBe('100.00');
});

test('deposit fails with invalid amount', function () {
    $user = User::factory()->create();
    $wallet = Wallet::factory()->create(['user_id' => $user->id]);

    $depositAction = app(DepositAction::class);

    expect(function () use ($depositAction, $wallet) {
        $depositAction->execute($wallet, 0);
    })->toThrow(InvalidArgumentException::class);
});
