<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasUuid;
use App\Support\FormSchema;

class Pathway extends Model
{
    use HasUuid;

    protected $table = 'pathways';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    /** Pathways whose protocol is female-only are not offered to male clients. */
    public function isAvailableFor($gender): bool
    {
        return !(FormSchema::isMale($gender) && config('protocols.' . $this->protocol_key . '.female_only'));
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }
}
