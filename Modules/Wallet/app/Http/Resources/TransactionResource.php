<?php

namespace Modules\Wallet\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'wallet_id' => $this->wallet_id,
            'related_wallet_id' => $this->related_wallet_id,
            'type' => $this->type,
            'status' => $this->status,
            'amount' => $this->amount,
            'description' => $this->description,
            'reference_id' => $this->reference_id,
            'created_at' => $this->created_at,
        ];
    }
}
