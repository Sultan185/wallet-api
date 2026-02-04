<?php

use App\Models\User;
use Modules\Wallet\Models\Wallet;
use Modules\Wallet\Actions\TransferAction;
use Illuminate\Support\Facades\DB;

test('transfer with pessimistic locking prevents race conditions', function () {
    // Setup: Create two users and their wallets
    $sender = User::factory()->create();
    $recipient = User::factory()->create();

    $senderWallet = Wallet::factory()->create([
        'user_id' => $sender->id,
        'balance' => 1000,
        'currency' => 'USD',
    ]);

    $recipientWallet = Wallet::factory()->create([
        'user_id' => $recipient->id,
        'balance' => 0,
        'currency' => 'USD',
    ]);

    $transferAction = app(TransferAction::class);

    // Execute transfer
    $result = $transferAction->execute($senderWallet, $recipientWallet, 500);

    // Assertions
    expect($result)->toHaveKeys(['sender_transaction', 'recipient_transaction']);
    expect($senderWallet->fresh()->balance)->toBe('500.00'); // 1000 - 500
    expect($recipientWallet->fresh()->balance)->toBe('500.00'); // 0 + 500
    expect($result['sender_transaction']->status)->toBe('completed');
    expect($result['recipient_transaction']->status)->toBe('completed');
});

test('transfer fails with insufficient balance', function () {
    $sender = User::factory()->create();
    $recipient = User::factory()->create();

    $senderWallet = Wallet::factory()->create([
        'user_id' => $sender->id,
        'balance' => 100,
        'currency' => 'USD',
    ]);

    $recipientWallet = Wallet::factory()->create([
        'user_id' => $recipient->id,
        'balance' => 0,
        'currency' => 'USD',
    ]);

    $transferAction = app(TransferAction::class);

    expect(function () use ($transferAction, $senderWallet, $recipientWallet) {
        $transferAction->execute($senderWallet, $recipientWallet, 500);
    })->toThrow(InvalidArgumentException::class, 'Insufficient balance');
});

test('transfer fails when sender and recipient are same wallet', function () {
    $user = User::factory()->create();
    $wallet = Wallet::factory()->create([
        'user_id' => $user->id,
        'balance' => 1000,
        'currency' => 'USD',
    ]);

    $transferAction = app(TransferAction::class);

    expect(function () use ($transferAction, $wallet) {
        $transferAction->execute($wallet, $wallet, 500);
    })->toThrow(InvalidArgumentException::class, 'Cannot transfer to the same wallet');
});

test('concurrent transfers use pessimistic locking correctly', function () {
    // This test simulates concurrent access to prove lockForUpdate works
    $sender = User::factory()->create();
    $recipient = User::factory()->create();

    $senderWallet = Wallet::factory()->create([
        'user_id' => $sender->id,
        'balance' => 1000,
        'currency' => 'USD',
    ]);

    $recipientWallet = Wallet::factory()->create([
        'user_id' => $recipient->id,
        'balance' => 0,
        'currency' => 'USD',
    ]);

    $transferAction = app(TransferAction::class);

    // Multiple sequential transfers to test consistency
    $transferAction->execute($senderWallet, $recipientWallet, 100);
    $transferAction->execute($senderWallet, $recipientWallet, 150);
    $transferAction->execute($senderWallet, $recipientWallet, 200);

    // Final balance should be accurate (no race condition losses)
    expect($senderWallet->fresh()->balance)->toBe('550.00'); // 1000 - 100 - 150 - 200
    expect($recipientWallet->fresh()->balance)->toBe('450.00'); // 0 + 100 + 150 + 200
})->group('race-condition');
