<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DuesPaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'member_name' => $this->member->full_name,
            'dues_id' => $this->dues_id,
            'dues_year' => $this->dues->year,
            'amount_paid' => $this->amount_paid,
            'balance' => $this->balance,
            'paid_on' => $this->paid_on?->toDateString(),
        ];
    }
}
