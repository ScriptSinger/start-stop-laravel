<?php

namespace App\Http\Controllers\Api;

use App\Enums\CatalogSort;
use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogSearchRequest;
use App\Http\Resources\CatalogProductResource;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\ServiceOffer;
use App\Services\StoreHours;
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
                            $terms->where(fn (Builder $matches) => $this->matchTerm($matches, $word));
                        }
                    });
            })
            ->orderByRaw('CASE WHEN sku = ? OR code = ? THEN 0 ELSE 1 END', [$search, $search])
            ->sortedBy(CatalogSort::Default)
            ->withCardData()->with(['manufacturer', 'supplier'])->limit(20)->get();

        logger()->debug('[FIX:catalog-search] Search completed', [
            'words' => count(explode(' ', $search)),
            'results' => $products->count(),
        ]);

        return CatalogProductResource::collection($products);
    }

    private function matchTerm(Builder $matches, string $word): void
    {
        $variants = match (mb_strtolower($word)) {
            'аком', 'akom' => ['АКОМ', 'AKOM'],
            default => [$word],
        };
        foreach ($variants as $variant) {
            $pattern = '%'.addcslashes($variant, '\\%_').'%';
            $matches->orWhereLike('products.name', $pattern)
                ->orWhereLike('products.code', $pattern)
                ->orWhereLike('products.sku', $pattern)
                ->orWhereHas('manufacturer', fn (Builder $brand) => $brand->whereLike('name', $pattern));
        }
    }

    public function show(string $id): CatalogProductResource
    {
        return new CatalogProductResource(Product::query()->visibleOnStorefront()
            ->withCardData()->with(['manufacturer', 'supplier'])->findOrFail($id));
    }

    public function services(StoreHours $hours): JsonResponse
    {
        $installation = ServiceOffer::query()->active()->where('slug', 'installation')->first();

        return response()->json(['data' => [
            'address' => config('shop.address'),
            'hours' => config('shop.opening_hours'),
            'exceptions' => $hours->upcoming(),
            'delivery_zones' => DeliveryZone::query()->active()->ordered()->get(['name', 'price']),
            'currency' => 'RUB',
            'installation' => $installation ? [
                'description' => $installation->description,
                'terms' => $installation->priceLabel(),
            ] : null,
        ]]);
    }
}
