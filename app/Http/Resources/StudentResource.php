<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'academic_result' => $this->academic_result,
            'english_level' => $this->english_level,
            'destination' => $this->destination,
            'comment' => $this->comment,
            'remarks' => $this->remarks,
            'interest' => $this->interest,
            'status' => $this->status,
            'lead_source' => $this->lead_source,
            'priority' => $this->priority,
            'image' => $this->image
                ? asset('storage/' . $this->image)
                : null,
            'counsellor_id' => $this->counsellor_id,
            'counsellor' => $this->whenLoaded('counsellor', function () {
                return [
                    'id' => $this->counsellor->id,
                    'name' => $this->counsellor->name,
                    'email' => $this->counsellor->email,
                ];
            }),
            'countries' => $this->whenLoaded('countries', function () {
                return $this->countries->map(function ($country) {
                    return [
                        'id' => $country->id,
                        'name' => $country->name,
                    ];
                });
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
