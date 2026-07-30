<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'name'                  => $this->name ?? "",
            'photo'                 => $this->photo ?? "",
            'email'                 => $this->email ?? "",
            'phone'                 => $this->phone,
            'is_active'             => $this->is_active,
            'is_verify'             => $this->is_verify,
            'lang'                  => $this->lang,
            'wallet'                => $this->wallet,
            'created_at'            => $this->created_at,
        ];
    }
}
