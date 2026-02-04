<?php

use App\Models\User;
use Modules\Wallet\Models\Wallet;
use Modules\Catalog\Models\Service;
use Modules\Catalog\Actions\PurchaseServiceAction;

test('user can purchase a service', function () {
    $user = User::factory()->create();
    $wallet = Wallet::factory()->create([
        'user_id' => $user->id,
        'balance' => 100,
    ]);

    $service = Service::factory()->create([
        'price' => 50,
        'is_active' => true,
    ]);

    $purchaseAction = app(PurchaseServiceAction::class);
    $transaction = $purchaseAction->execute($wallet, $service);

    expect($wallet->fresh()->balance)->toBe('50.00'); // 100 - 50
    expect($transaction->type)->toBe('withdrawal');
    expect($transaction->status)->toBe('completed');
});

test('purchase fails with insufficient balance', function () {
    $user = User::factory()->create();
    $wallet = Wallet::factory()->create([
        'user_id' => $user->id,
        'balance' => 30,
    ]);

    $service = Service::factory()->create([
        'price' => 50,
        'is_active' => true,
    ]);

    $purchaseAction = app(PurchaseServiceAction::class);

    expect(function () use ($purchaseAction, $wallet, $service) {
        $purchaseAction->execute($wallet, $service);
    })->toThrow(InvalidArgumentException::class, 'Insufficient wallet balance to purchase this service');
});

test('purchase fails with inactive service', function () {
    $user = User::factory()->create();
    $wallet = Wallet::factory()->create([
        'user_id' => $user->id,
        'balance' => 100,
    ]);

    $service = Service::factory()->create([
        'price' => 50,
        'is_active' => false,
    ]);

    $purchaseAction = app(PurchaseServiceAction::class);

    expect(function () use ($purchaseAction, $wallet, $service) {
        $purchaseAction->execute($wallet, $service);
    })->toThrow(InvalidArgumentException::class, 'Service is not available');
});
