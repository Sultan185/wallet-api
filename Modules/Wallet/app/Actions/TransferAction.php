<?php

namespace Modules\Wallet\Actions;

use Modules\Wallet\Models\Wallet;
use Modules\Wallet\Models\Transaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TransferAction
{
    /**
     * Transfer funds between wallets using two-phase commit pattern.
     *
     * @param Wallet $senderWallet
     * @param Wallet $recipientWallet
     * @param float $amount
     * @param string|null $description
     * @return array ['sender_transaction', 'recipient_transaction']
     */
    public function execute(Wallet $senderWallet, Wallet $recipientWallet, float $amount, ?string $description = null): array
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than 0');
        }

        if ($senderWallet->id === $recipientWallet->id) {
            throw new InvalidArgumentException('Cannot transfer to the same wallet');
        }

        return DB::transaction(function () use ($senderWallet, $recipientWallet, $amount, $description) {
            // Phase 1: Lock both wallets (pessimistic locking)
            // Lock sender first to prevent deadlock
            $sender = Wallet::lockForUpdate()->findOrFail($senderWallet->id);
            $recipient = Wallet::lockForUpdate()->findOrFail($recipientWallet->id);

            // Validate sender has sufficient balance
            if ($sender->balance < $amount) {
                throw new InvalidArgumentException('Insufficient balance');
            }

            $referenceId = 'TRF-' . uniqid();

            // Phase 2: Create pending transactions
            $senderTransaction = Transaction::create([
                'wallet_id' => $sender->id,
                'related_wallet_id' => $recipient->id,
                'type' => 'transfer_out',
                'status' => 'pending',
                'amount' => $amount,
                'description' => $description,
                'reference_id' => $referenceId . '-OUT',
            ]);

            $recipientTransaction = Transaction::create([
                'wallet_id' => $recipient->id,
                'related_wallet_id' => $sender->id,
                'type' => 'transfer_in',
                'status' => 'pending',
                'amount' => $amount,
                'description' => $description,
                'reference_id' => $referenceId . '-IN',
            ]);

            // Phase 3: Deduct from sender
            $sender->decrement('balance', $amount);

            // Phase 4: Add to recipient
            $recipient->increment('balance', $amount);

            // Phase 5: Mark transactions as completed
            $senderTransaction->update(['status' => 'completed']);
            $recipientTransaction->update(['status' => 'completed']);

            return [
                'sender_transaction' => $senderTransaction->fresh(),
                'recipient_transaction' => $recipientTransaction->fresh(),
            ];
        });
    }
}
