<?php

namespace App\Http\Resources;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role->value,
            'name' => $this->name,
            'phone' => $this->phone,
            'city' => $this->city,
            'city_name' => __('cities.'.$this->city),
            'locale' => $this->locale,
            'status' => $this->status->value,
            'delivery_address' => $this->delivery_address,
            $this->mergeWhen($this->role === Role::Merchant, fn () => [
                'store_name' => $this->store_name,
                'commercial_reg_no' => $this->commercial_reg_no,
                'rating' => $this->rating,
            ]),
            $this->mergeWhen($this->role === Role::Driver, fn () => ['is_available' => $this->is_available]),
        ];
    }
}
