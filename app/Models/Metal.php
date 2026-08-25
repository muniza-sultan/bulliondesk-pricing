<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Metal extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'unit', 'purity'];

    public function priceTicks(): HasMany
    {
        return $this->hasMany(PriceTick::class);
    }

    public function latestPrice(): ?PriceTick
    {
        return $this->priceTicks()->latest('ticked_at')->first();
    }
}
