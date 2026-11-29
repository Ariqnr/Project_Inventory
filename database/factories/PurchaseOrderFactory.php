<?php

namespace Database\Factories;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'po_number' => 'PO-'.now()->format('Ymd').'-'.strtoupper(fake()->unique()->bothify('####')),
            'supplier_id' => Supplier::factory(),
            'status' => 'draft',
            'total_amount' => fake()->numberBetween(500, 10000) * 1000,
            'notes' => 'Auto-generated Draft PO based on safety stock threshold.',
        ];
    }
}
