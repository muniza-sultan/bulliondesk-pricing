<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PriceTickResource;
use App\Models\Metal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PriceController extends Controller
{
    public function latest(string $code): JsonResponse|PriceTickResource
    {
        $metal = Metal::where('code', strtoupper($code))->firstOrFail();
        $latest = $metal->latestPrice();

        if (! $latest) {
            return response()->json(['message' => 'No price data yet for this metal.'], 404);
        }

        return new PriceTickResource($latest);
    }

    public function history(Request $request, string $code): AnonymousResourceCollection
    {
        $metal = Metal::where('code', strtoupper($code))->firstOrFail();

        $hours = min(720, max(1, (int) $request->query('hours', 24))); // cap at 30 days

        $ticks = $metal->priceTicks()
            ->where('ticked_at', '>=', now()->subHours($hours))
            ->orderBy('ticked_at')
            ->get();

        return PriceTickResource::collection($ticks);
    }
}
