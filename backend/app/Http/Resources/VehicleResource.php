<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'make' => $this->make,
            'model' => $this->model,
            'year' => $this->model_year,
            'engine' => $this->engine,
            'trim' => $this->trim,
            'fuel_type' => ['value' => $this->fuel_type->value, 'label' => $this->fuel_type->label()],
        ];
    }
}
