<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $threshold = (int) setting('renewal_reminder_days', 14);

        return [
            'uuid'             => $this->uuid,
            'title'            => $this->title,
            'pathway'          => $this->pathway ? ['uuid' => $this->pathway->uuid, 'title' => $this->pathway->title] : null,
            'duration_months'  => $this->duration_months,
            'plan_type'        => $this->duration_months ? $this->duration_months . 'M' : null,
            'start_date'       => $this->start_date->toDateString(),
            'end_date'         => $this->end_date->toDateString(),
            'end_date_label'   => $this->end_date->format('d M Y'),
            'days_left'        => $this->days_left,
            'total_days'       => $this->total_days,
            'progress_percent' => $this->progress_percent,
            'status'           => $this->status,
            'show_renewal_cta' => $this->status === 'Active' && $this->days_left <= $threshold,
            // Pricing & payments (payments are recorded by the coach; paid counts only status Paid)
            'currency'           => $this->currency,
            'currency_symbol'    => $this->currency_symbol,
            'total_amount'       => is_null($this->total_amount) ? null : (float) $this->total_amount,
            'amount_paid'        => $this->amount_paid,
            'balance_due'        => $this->balance_due,
            'total_amount_label' => $this->formatMoney($this->total_amount),
            'amount_paid_label'  => $this->formatMoney($this->amount_paid),
            'balance_due_label'  => $this->formatMoney($this->balance_due),
            'payment_status'     => $this->payment_status,
            'payments'           => PlanPaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
