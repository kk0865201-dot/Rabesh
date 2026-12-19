<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConsultationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer' => ['id' => $this->customer->id, 'name' => $this->customer->name],
            'merchant' => ['id' => $this->merchant->id, 'store_name' => $this->merchant->store_name],
            'part' => $this->part ? ['id' => $this->part->id, 'name' => $this->part->name] : null,
            'unread_count' => (int) ($this->unread_count ?? 0),
            'last_message' => $this->whenLoaded('latestMessage', fn () => $this->latestMessage
                ? new MessageResource($this->latestMessage) : null),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
