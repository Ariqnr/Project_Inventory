<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'aisle',
    'level',
    'max_capacity',
    'used_capacity',
])]
class Rack extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'max_capacity' => 'integer',
            'used_capacity' => 'integer',
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'rack_id');
    }

    /**
     * Method cekKapasitas() sesuai Class Diagram Sistem Gudang Manufaktur.
     */
    public function cekKapasitas(int $additionalQty = 1): bool
    {
        return ($this->used_capacity + $additionalQty) <= $this->max_capacity;
    }

    /**
     * Sisa kapasitas rak yang masih tersedia.
     */
    public function remainingCapacity(): int
    {
        return max(0, $this->max_capacity - $this->used_capacity);
    }

    /**
     * Persentase keterisian rak (0 - 100).
     */
    public function utilizationPercent(): int
    {
        if ($this->max_capacity <= 0) {
            return 100;
        }

        return min(100, (int) round(($this->used_capacity / $this->max_capacity) * 100));
    }
}
