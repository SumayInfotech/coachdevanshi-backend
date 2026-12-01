<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

/**
 * A payment the coach recorded against a client's plan (plans are paid outside the app).
 */
class PlanPayment extends Model
{
    use HasUuid;

    protected $table = 'plan_payments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_uuid', 'uuid');
    }

    public function plan()
    {
        return $this->belongsTo(UserPlan::class, 'user_plan_uuid', 'uuid');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by_uuid', 'uuid');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'Paid');
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return config('payments.methods.'.$this->payment_method, ucfirst(str_replace('_', ' ', (string) $this->payment_method)));
    }
}
