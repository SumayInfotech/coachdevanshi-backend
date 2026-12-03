<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use App\Traits\HasUuid;

class UserPlan extends Model
{
    use HasUuid;

    protected $table = 'user_plans';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'duration_months' => 'integer',
            'total_amount' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid', 'uuid');
    }

    public function pathway()
    {
        return $this->belongsTo(Pathway::class, 'pathway_uuid', 'uuid');
    }

    public function payments()
    {
        return $this->hasMany(PlanPayment::class, 'user_plan_uuid', 'uuid');
    }

    /**
     * Status as the client sees it. The hourly app:send-checkin-reminders job writes "Expired" to the
     * database once a plan has ended; until it runs (or when the scheduler isn't set up), an Active plan
     * whose end date has passed is still reported as Expired here.
     */
    protected function status(): Attribute
    {
        return Attribute::get(function ($value) {
            $end = $this->end_date;

            return $value === 'Active' && $end && $end->lt(now()->startOfDay()) ? 'Expired' : $value;
        });
    }

    /**
     * Plans that are Active and have not ended yet (includes plans that start in the future).
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'Active')->whereDate('end_date', '>=', now()->toDateString());
    }

    /**
     * Ended plans: marked Expired, or still Active in the database with an end date in the past.
     */
    public function scopeExpired($query)
    {
        return $query->where(fn ($q) => $q->where('status', 'Expired')
            ->orWhere(fn ($q) => $q->where('status', 'Active')->whereDate('end_date', '<', now()->toDateString())));
    }

    /**
     * active (running today) | upcoming (starts later) | expired (ended) | deactivated (cancelled by the coach)
     */
    public function getPlanStatusAttribute(): string
    {
        return match ($this->status) {
            'Cancelled' => 'deactivated',
            'Expired'   => 'expired',
            default     => $this->start_date && $this->start_date->gt(now()->startOfDay()) ? 'upcoming' : 'active',
        };
    }

    /**
     * Adds `paid_total` (sum of Paid payments) so lists don't query once per plan.
     */
    public function scopeWithPaymentTotals($query)
    {
        return $query->withSum(['payments as paid_total' => fn ($q) => $q->where('status', 'Paid')], 'amount');
    }

    /**
     * Sum of payments with status Paid (Pending, Failed and Refunded don't count).
     */
    public function getAmountPaidAttribute(): float
    {
        if (array_key_exists('paid_total', $this->attributes)) {
            $paid = $this->attributes['paid_total'];
        } elseif ($this->relationLoaded('payments')) {
            $paid = $this->payments->where('status', 'Paid')->sum('amount');
        } else {
            $paid = $this->payments()->paid()->sum('amount');
        }

        return round((float) $paid, 2);
    }

    /**
     * Total amount minus paid; null when no total was set. Negative means overpaid.
     */
    public function getBalanceDueAttribute(): ?float
    {
        return is_null($this->total_amount) ? null : round((float) $this->total_amount - $this->amount_paid, 2);
    }

    /**
     * not_set (no total) | unpaid | partial | paid
     */
    public function getPaymentStatusAttribute(): string
    {
        if (is_null($this->total_amount)) {
            return 'not_set';
        }
        if ($this->balance_due <= 0) {
            return 'paid';
        }

        return $this->amount_paid > 0 ? 'partial' : 'unpaid';
    }

    public function getCurrencySymbolAttribute(): string
    {
        return config('payments.currencies.' . $this->currency, $this->currency . ' ');
    }

    public function formatMoney($amount): ?string
    {
        return is_null($amount) ? null : formatMoney($amount, $this->currency);
    }

    public function getDaysLeftAttribute(): int
    {
        return max(0, (int) now()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay(), false));
    }

    public function getTotalDaysAttribute(): int
    {
        return max(1, (int) $this->start_date->diffInDays($this->end_date));
    }

    public function getProgressPercentAttribute(): int
    {
        $elapsed = (int) $this->start_date->diffInDays(now()->startOfDay(), false);
        return (int) min(100, max(0, round($elapsed / $this->total_days * 100)));
    }
}
