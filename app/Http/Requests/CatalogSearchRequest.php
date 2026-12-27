<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CatalogSearchRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['query' => ['required', 'string', 'min:2', 'max:100', 'regex:/[\pL\pN]/u']];
    }
}
