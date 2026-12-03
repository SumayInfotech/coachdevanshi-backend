<?php

namespace App\Http\Resources;

use App\Support\FormSchema;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WeeklyCheckinResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Menstrual cycle fields don't apply to male clients (anything stored earlier is kept, not shown)
        $cycle = !FormSchema::isMale($request->user()?->gender);

        return [
            'uuid'              => $this->uuid,
            'record_date'       => $this->record_date->toDateString(),
            'is_baseline'       => $this->is_baseline,
            'weight'            => $this->weight,
            'weight_unit'       => $this->weight_unit,
            'measurements'      => [
                'chest'   => $this->chest,
                'abdomen' => $this->abdomen,
                'waist'   => $this->waist,
                'hip'     => $this->hip,
                'thigh'   => $this->thigh,
                'arm'     => $this->arm,
                'unit'    => $this->measurement_unit,
            ],
            'self_confidence'   => $this->self_confidence,
            'last_period_start' => $cycle ? $this->last_period_start?->toDateString() : null,
            'cycle_day'         => $cycle ? $this->cycle_day : null,
            'cycle_notes'       => $cycle ? $this->cycle_notes : null,
            'cravings_level'    => $this->cravings_level,
            'cravings_notes'    => $this->cravings_notes,
            'travelled'         => $this->travelled,
            'travel_notes'      => $this->travel_notes,
            'wins'              => $this->wins,
            'proud_moments'     => $this->proud_moments,
            'struggles'         => $this->struggles,
            'notes'             => $this->notes,
            'extra'             => $this->extra ?? (object) [],
            'photos'            => filesPayload($this->photos),
            'created_at'        => apiDateTime($this->created_at),
            'updated_at'        => apiDateTime($this->updated_at),
        ];
    }
}
