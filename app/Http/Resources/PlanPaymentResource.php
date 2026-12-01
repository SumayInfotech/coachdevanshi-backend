<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A payment recorded by the coach. Internal notes are not exposed to the app.
 */
class PlanPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $currency = $this->relationLoaded('plan') && $this->plan ? $this->plan->currency : config('payments.default_currency');

        return [
            'uuid' => $this->uuid,
            'plan' => $this->whenLoaded('plan', fn () => $this->plan ? ['uuid' => $this->plan->uuid, 'title' => $this->plan->title] : null),
            'amount' => (float) $this->amount,
            'currency' => $currency,
            'amount_label' => formatMoney($this->amount, $currency),
            'payment_date' => $this->payment_date->toDateString(),
            'payment_date_label' => $this->payment_date->format('d M Y'),
            'payment_method' => $this->payment_method,
            'payment_method_label' => $this->payment_method_label,
            'transaction_id' => $this->transaction_id,
            'status' => $this->status,
        ];
    }
}
