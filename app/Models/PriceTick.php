<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceTick extends Model
{
    use HasFactory;

    protected $fillable = ['metal_id', 'price', 'currency', 'source', 'ticked_at'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:4',
            'ticked_at' => 'datetime',
        ];
    }

    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }
}
