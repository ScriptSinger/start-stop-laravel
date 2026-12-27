<?php

namespace App\Http\Controllers\Api;

use App\Enums\CatalogSort;
use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogSearchRequest;
use App\Http\Resources\CatalogProductResource;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\ServiceOffer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class CatalogController extends Controller
{
    public function index(CatalogSearchRequest $request): AnonymousResourceCollection
    {
        $search = $request->string('query')->squish()->toString();
        $products = Product::query()->visibleOnStorefront()
            ->where(function (Builder $query) use ($search): void {
                $query->where('sku', $search)->orWhere('code', $search)
                    ->orWhere(function (Builder $terms) use ($search): void {
                        foreach (explode(' ', $search) as $word) {
                            $pattern = '%'.addcslashes($word, '\\%_').'%';
                            $terms->where(fn (Builder $matches) => $matches
                                ->whereLike('products.name', $pattern)
                                ->orWhereLike('products.code', $pattern)
                                ->orWhereLike('products.sku', $pattern)
                                ->orWhereHas('manufacturer', fn (Builder $brand) => $brand->whereLike('name', $pattern)));
                        }
                    });
            })
            ->orderByRaw('CASE WHEN sku = ? OR code = ? THEN 0 ELSE 1 END', [$search, $search])
            ->sortedBy(CatalogSort::Default)
            ->withCardData()->with(['manufacturer', 'supplier'])->limit(20)->get();

        return CatalogProductResource::collection($products);
    }

    public function show(string $id): CatalogProductResource
    {
        return new CatalogProductResource(Product::query()->visibleOnStorefront()
            ->withCardData()->with(['manufacturer', 'supplier'])->findOrFail($id));
    }

    public function services(): JsonResponse
    {
        $installation = ServiceOffer::query()->active()->where('slug', 'installation')->first();

        return response()->json(['data' => [
            'address' => config('shop.address'),
            'hours' => config('shop.opening_hours'),
            'exceptions' => config('shop.opening_hours_exceptions'),
            'delivery_zones' => DeliveryZone::query()->active()->ordered()->get(['name', 'price']),
            'currency' => 'RUB',
            'installation' => $installation ? [
                'description' => $installation->description,
                'terms' => $installation->priceLabel(),
            ] : null,
        ]]);
    }
}
