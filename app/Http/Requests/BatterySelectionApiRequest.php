<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class BatterySelectionApiRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:150'],
            'generation' => ['nullable', 'string', 'max:200'],
            'engine' => ['nullable', 'string', 'max:200'],
            'budget' => ['nullable', 'integer', 'min:1', 'max:10000000'],
        ];
    }
}
