<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MetalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $latest = $this->latestPrice();

        return [
            'code' => $this->code,
            'name' => $this->name,
            'unit' => $this->unit,
            'purity' => $this->purity,
            'latest_price' => $latest ? (float) $latest->price : null,
            'currency' => $latest?->currency,
            'ticked_at' => $latest?->ticked_at?->toIso8601String(),
        ];
    }
}
