<?php

namespace App\Http\Requests;

use App\Services\MetrikaLead;

trait ResolvesMetrikaClientId
{
    protected function prepareForValidation(): void
    {
        if (! config('shop.metrika_counter_id') || $this->filled('metrika_client_id')) {
            return;
        }

        $client = MetrikaLead::clientId($this);
        if ($client !== null) {
            $this->merge(['metrika_client_id' => $client]);
        }
    }
}
