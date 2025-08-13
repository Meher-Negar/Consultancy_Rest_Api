<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class FollowUpResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'counsellor_id' => $this->counsellor_id,
            'next_date' => $this->next_date,
            'message' => $this->message,
            'status' => $this->status,
            'priority' => $this->priority,
            'calendar_event_id' => $this->calendar_event_id,
            'calendar_event_link' => $this->calendar_event_link,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'student' => $this->whenLoaded('student'),
            'counsellor' => $this->whenLoaded('counsellor'),
        ];
    }
}
