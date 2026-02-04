<?php

namespace Modules\Wallet\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\Wallet\Actions\DepositAction;
use Modules\Wallet\Actions\TransferAction;
use Modules\Wallet\Models\Wallet;
use Modules\Wallet\Http\Requests\DepositRequest;
use Modules\Wallet\Http\Requests\TransferRequest;
use Modules\Wallet\Http\Resources\WalletResource;
use Modules\Wallet\Http\Resources\TransactionResource;

class WalletController extends Controller
{
    public function __construct(
        private DepositAction $depositAction,
        private TransferAction $transferAction,
    ) {}

    public function show()
    {
        $wallet = auth()->user()->wallet;
        if (!$wallet) {
            return response()->json(['message' => 'Wallet not found'], 404);
        }

        return response()->json(['data' => new WalletResource($wallet)]);
    }

    public function deposit(DepositRequest $request)
    {
        try {
            $wallet = auth()->user()->wallet;
            if (!$wallet) {
                return response()->json(['message' => 'Wallet not found'], 404);
            }

            $transaction = $this->depositAction->execute(
                $wallet,
                $request->amount,
                $request->description
            );

            return response()->json([
                'message' => 'Deposit successful',
                'data' => new TransactionResource($transaction->load('wallet')),
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function transfer(TransferRequest $request)
    {
        try {
            $senderWallet = auth()->user()->wallet;
            if (!$senderWallet) {
                return response()->json(['message' => 'Wallet not found'], 404);
            }

            $recipientWallet = Wallet::where('user_id', $request->recipient_user_id)->first();
            if (!$recipientWallet) {
                return response()->json(['message' => 'Recipient wallet not found'], 404);
            }

            $result = $this->transferAction->execute(
                $senderWallet,
                $recipientWallet,
                $request->amount,
                $request->description
            );

            return response()->json([
                'message' => 'Transfer successful',
                'data' => [
                    'sender' => new TransactionResource($result['sender_transaction']),
                    'recipient' => new TransactionResource($result['recipient_transaction']),
                ],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function transactions()
    {
        $wallet = auth()->user()->wallet;
        if (!$wallet) {
            return response()->json(['message' => 'Wallet not found'], 404);
        }

        $transactions = $wallet->transactions()->latest()->paginate(15);

        return response()->json(['data' => TransactionResource::collection($transactions)]);
    }
}
