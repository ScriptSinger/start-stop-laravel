<?php

declare(strict_types=1);

namespace App\Services\Supplier;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class SupplierProductSearch
{
    public function search(Request $request): array
    {
        $data = $request->validate(['query' => ['nullable', 'string', 'max:150']]);
        $search = trim($data['query'] ?? '');
        if ($search === '') {
            return [];
        }

        $products = Product::query()->with('attributeValues.attribute')
            ->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', $search)->orWhere('sku', $search);
                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }
            })->orderBy('name')->limit(30)->get();

        return $products->map(fn (Product $product): array => [
            'value' => (string) $product->id,
            'name' => $product->name,
            'status' => $product->status ? 'Активен' : 'Неактивен',
            'price' => number_format($product->displayPrice(), fmod($product->displayPrice(), 1.0) !== 0.0 ? 2 : 0, ',', ' ').' ₽',
            'specifications' => $product->specifications(),
            'label' => $product->name.' · ID '.$product->id.' · '.($product->status ? 'Активен' : 'Неактивен')
                .' · '.implode(' · ', array_filter([$product->code, $product->sku, $product->attributeValues->pluck('value')->implode(', ')])),
        ])->all();
    }
}
