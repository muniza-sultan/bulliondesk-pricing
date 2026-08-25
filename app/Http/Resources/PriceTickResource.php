<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PriceTickResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'price' => (float) $this->price,
            'currency' => $this->currency,
            'ticked_at' => $this->ticked_at->toIso8601String(),
        ];
    }
}
