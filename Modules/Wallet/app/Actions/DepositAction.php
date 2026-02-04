<?php

namespace Modules\Wallet\Actions;

use Modules\Wallet\Models\Wallet;
use Modules\Wallet\Models\Transaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DepositAction
{
    /**
     * Deposit funds into a wallet.
     *
     * @param Wallet $wallet
     * @param float $amount
     * @param string|null $description
     * @return Transaction
     */
    public function execute(Wallet $wallet, float $amount, ?string $description = null): Transaction
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than 0');
        }

        return DB::transaction(function () use ($wallet, $amount, $description) {
            // Lock the wallet to prevent race conditions
            $wallet = Wallet::lockForUpdate()->findOrFail($wallet->id);

            // Update wallet balance
            $wallet->increment('balance', $amount);

            // Create transaction record
            $transaction = Transaction::create([
                'wallet_id' => $wallet->id,
                'type' => 'deposit',
                'status' => 'completed',
                'amount' => $amount,
                'description' => $description,
                'reference_id' => 'DEP-' . uniqid(),
            ]);

            return $transaction;
        });
    }
}
