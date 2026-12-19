<?php

namespace App\Http\Resources;

use App\Enums\PartStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'oem_number' => $this->oem_number,
            'description' => $this->description,
            'condition' => ['value' => $this->condition_grade->value, 'label' => $this->condition_grade->label()],
            'price' => $this->price,
            'quantity' => $this->quantity,
            // False for a favourite that is no longer offered (FR-5.4).
            'available' => $this->status === PartStatus::Published && ! $this->trashed()
                && $this->quantity > 0 && (bool) $this->merchant?->isActive(),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'merchant' => $this->whenLoaded('merchant', fn () => $this->merchant ? [
                'id' => $this->merchant->id,
                'store_name' => $this->merchant->store_name,
                'city' => $this->merchant->city,
                'rating' => $this->merchant->rating,
            ] : null),
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map->url()),
            'vehicles' => VehicleResource::collection($this->whenLoaded('vehicles')),
        ];
    }
}
