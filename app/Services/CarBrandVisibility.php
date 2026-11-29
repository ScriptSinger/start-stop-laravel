<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CarBrandVisibility
{
    /** @return list<string> */
    public function disabled(): array
    {
        return DB::table('disabled_car_brands')->pluck('name')->all();
    }

    public function isEnabled(string $brand): bool
    {
        return ! in_array($brand, $this->disabled(), true);
    }
}
