<?php

namespace App\Http\Controllers\Api;

use App\Enums\CatalogSort;
use App\Http\Controllers\Controller;
use App\Http\Requests\BatterySelectionApiRequest;
use App\Http\Resources\CatalogProductResource;
use App\Models\BatteryFitment;
use App\Models\Product;
use App\Services\BatterySelection;
use Illuminate\Http\JsonResponse;

final class BatterySelectionController extends Controller
{
    public function __invoke(BatterySelectionApiRequest $request, BatterySelection $selection): JsonResponse
    {
        $brand = $request->string('brand')->toString();
        $model = $request->string('model')->toString();
        $generation = $request->string('generation')->toString();
        $engine = $request->string('engine')->toString();

        if ($brand === '') {
            return $this->ask('brand', collect($selection->brands())->collapse()->pluck('name')->all());
        }
        $models = $selection->models($brand);
        if (! $models->containsStrict($model)) {
            return $this->ask('model', $models->all());
        }
        $generations = $selection->generations($brand, $model)->pluck('name');
        if (! $generations->containsStrict($generation)) {
            return $this->ask('generation', $generations->all());
        }
        $engines = $generation === BatterySelection::DEFAULT_GENERATION_LABEL
            ? BatteryFitment::query()->where('brand', $brand)->where('model', $model)
                ->where(fn ($query) => $query->whereNull('generation')->orWhere('generation', ''))
                ->whereNotNull('engine')->where('engine', '!=', '')->distinct()->pluck('engine')
            : $selection->engines($brand, $model, $generation);
        if ($engines->isNotEmpty() && ! $engines->containsStrict($engine)) {
            return $this->ask('engine', $engines->all());
        }

        $fitment = $selection->findFitment($brand, $model, $generation, $engine);
        if (! $fitment?->hasSelectionData()) {
            return $this->ask('specifications', []);
        }

        $products = Product::query()->visibleOnStorefront()->available()->fitsBattery($fitment)
            ->withCardData()->with(['manufacturer', 'supplier'])->sortedBy(CatalogSort::PriceAsc);
        if ($request->filled('budget')) {
            $products->whereRaw('('.Product::displayPriceSql().') <= CAST(? AS DECIMAL(20,4))',
                [config('shop.supplier_order_min_quantity'), $request->integer('budget')]);
        }

        return response()->json([
            'missing' => null,
            'options' => [],
            'data' => CatalogProductResource::collection($products->limit(20)->get()),
        ]);
    }

    /** @param list<string> $options */
    private function ask(string $field, array $options): JsonResponse
    {
        return response()->json(['missing' => $field, 'options' => array_values($options), 'data' => []]);
    }
}
