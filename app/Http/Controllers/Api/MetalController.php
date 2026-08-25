<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MetalResource;
use App\Models\Metal;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MetalController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return MetalResource::collection(Metal::all());
    }
}
