<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Log;

trait ResolvesMetrikaClientId
{
    protected function prepareForValidation(): void
    {
        if (! config('shop.metrika_counter_id') || $this->filled('metrika_client_id')) {
            return;
        }

        $cookie = $this->cookie('_ym_uid');
        $valid = is_string($cookie) && preg_match('/^[0-9]{1,32}$/D', $cookie) === 1;
        if ($valid) {
            $this->merge(['metrika_client_id' => $cookie]);
        }

        Log::debug('[FIX] Metrika ClientID fallback', [
            'route' => $this->route()?->getName(),
            'cookie_present' => $cookie !== null,
            'resolved' => $valid,
        ]);
    }
}
