<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'image' => $this->image ? asset('storage/' . $this->image) : null,
            'roles' => $this->getRoleNames()->toArray(), // Role names
            'permissions' => $this->getAllPermissions()->pluck('name')->toArray(), // Include role-based permissions
            'is_super_admin'=>$this->is_super_admin,
        ];
    }
}
