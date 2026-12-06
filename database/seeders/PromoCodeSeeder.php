<?php

namespace Database\Seeders;

use App\Models\PromoCode;
use Illuminate\Database\Seeder;

class PromoCodeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PromoCode::query()->firstOrCreate(
            ['code' => 'ИСКРА'],
            ['channel' => 'Яндекс Директ', 'discount' => 300, 'enabled' => true],
        );
    }
}
