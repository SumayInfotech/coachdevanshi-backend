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
            // status: Active | Expired | Cancelled (an ended plan is Expired even before the nightly job updates it)
            'status'            => $this->status,
            // plan_status: active | upcoming | expired | deactivated
            'plan_status'       => $this->plan_status,
            'plan_status_label' => __('api.plan_status_' . $this->plan_status),
            'is_active'         => $this->plan_status === 'active',
            'show_renewal_cta'  => $this->status === 'Active' && $this->days_left <= $threshold,
            // Pricing & payments (payments are recorded by the coach; paid counts only status Paid)
            'currency'           => $this->currency,
            'currency_symbol'    => $this->currency_symbol,
            'total_amount'       => is_null($this->total_amount) ? null : (float) $this->total_amount,
            'amount_paid'        => $this->amount_paid,
            'balance_due'        => $this->balance_due,
            'total_amount_label' => $this->formatMoney($this->total_amount),
            'amount_paid_label'  => $this->formatMoney($this->amount_paid),
            'balance_due_label'  => $this->formatMoney($this->balance_due),
            // payment_status: not_set (no price yet) | unpaid | partial | paid
            'payment_status'       => $this->payment_status,
            'payment_status_label' => __('payments.payment_status_' . $this->payment_status),
            'is_paid'              => $this->payment_status === 'paid',
            'payments'           => PlanPaymentResource::collection($this->whenLoaded('payments')),
        ];
    }
}
