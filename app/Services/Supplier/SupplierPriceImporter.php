<?php

namespace App\Services\Supplier;

use App\Enums\SupplierPriceFormat;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Загрузка прайса поставщика: обновляет его предложения и пересчитывает
 * «под заказ» у товаров. Пробный прогон рассчитывает изменения без записи.
 *
 * Позиции, которых нет в новом прайсе, считаются снятыми с продажи (остаток 0,
 * из прайса исключены). Названия и привязки к товарам уже загруженных
 * позиций не меняются.
 */
class SupplierPriceImporter
{
    public function __construct(
        private SupplierPriceReader $reader,
        private SupplierStockSync $sync,
        private SupplierCodeMigrationPreview $codeMigration,
    ) {}

    public function run(Supplier $supplier, string $path, bool $apply, ?string $confirmedCodeMatches = null): SupplierImportReport
    {
        return $apply
            ? DB::transaction(function () use ($supplier, $path, $confirmedCodeMatches): SupplierImportReport {
                $supplier = Supplier::query()->lockForUpdate()->findOrFail($supplier->id);

                return $this->import($supplier, $path, true, $confirmedCodeMatches);
            })
            : $this->import($supplier, $path, false);
    }

    private function import(Supplier $supplier, string $path, bool $apply, ?string $confirmedCodeMatches = null): SupplierImportReport
    {
        $now = now();
        $existing = $supplier->offers()->get()->keyBy('supplier_code');
        $productsByName = $this->productsByName();

        $rowsToImport = $this->reader->offers($supplier->format, $path);
        $codeMatches = collect();
        $approximateQuantities = collect();
        $codeConflicts = 0;
        $codeConflictOffers = collect();
        $codeMissing = collect();
        $migratedIds = [];
        if ($supplier->format === SupplierPriceFormat::Dars) {
            $rowsToImport = collect($rowsToImport);
            if ($rowsToImport->pluck('code')->duplicates()->isNotEmpty()) {
                throw new RuntimeException('В прайсе ДАРС найдены повторяющиеся коды. Проверьте файл.');
            }
            $migration = $this->codeMigration->inspect($existing->values(), $rowsToImport);
            $codeConflicts = $migration['ambiguous']->count();
            $codeConflictOffers = $migration['ambiguous']->map(fn (SupplierOffer $offer): array => ['name' => $offer->name, 'product_id' => $offer->product_id])->values();
            $codeMissing = $migration['missing']->map(fn (SupplierOffer $offer): array => ['name' => $offer->name, 'product_id' => $offer->product_id])->values();
            if ($apply && $codeConflicts > 0) {
                throw new RuntimeException('Не применено: найдены неоднозначные соответствия кодов ДАРС. Проверьте предложения.');
            }
            $candidateMatches = $migration['matched']->map(fn (array $match): array => [
                'offer_id' => $match['offer']->id,
                'name' => $match['offer']->name,
                'code' => $match['code'],
                'product_id' => $match['offer']->product_id,
            ])->sortBy('offer_id')->values();
            $fingerprint = hash('sha256', json_encode($candidateMatches->all(), JSON_THROW_ON_ERROR));
            if ($apply && (($candidateMatches->isNotEmpty() && $confirmedCodeMatches === null) || ($confirmedCodeMatches !== null && ! hash_equals($fingerprint, $confirmedCodeMatches)))) {
                throw new RuntimeException('Не применено: проверьте соответствия кодов в отчёте. Если данные изменились, откройте отчёт заново.');
            }
            foreach ($migration['matched'] as $match) {
                $offer = $match['offer'];
                $codeMatches->push(['offer_id' => $offer->id, 'name' => $offer->name, 'code' => $match['code'], 'product_id' => $offer->product_id]);
                $migratedIds[] = $offer->id;
                $existing->forget($offer->supplier_code);
                $apply ? $offer->update(['supplier_code' => $match['code']]) : $offer->fill(['supplier_code' => $match['code']]);
                $existing->put($match['code'], $offer);
            }
            $approximateQuantities = $rowsToImport->filter(fn (array $row): bool => $row['quantity_original'] === '>50')
                ->map(fn (array $row): array => ['name' => $row['name'], 'code' => $row['code'], 'quantity' => $row['quantity_original']])->values();
        }

        $seen = [];
        $rows = $duplicates = $created = $costChanged = $linkedByName = 0;
        $unlinked = collect();
        $costChanges = collect();
        $previewOffers = collect();

        foreach ($rowsToImport as $row) {
            $rows++;

            if (isset($seen[$row['code']])) {
                $duplicates++;

                continue;
            }

            $seen[$row['code']] = true;
            $offer = $existing->get($row['code']);

            if ($offer === null) {
                $productId = $productsByName[SupplierPriceReader::normalizeName($row['name'])] ?? null;
                $linkedByName += $productId !== null ? 1 : 0;

                $attributes = [
                    'supplier_code' => $row['code'],
                    'name' => $row['name'],
                    'cost' => $row['cost'],
                    'quantity' => $row['quantity'],
                    'product_id' => $productId,
                    'in_price' => true,
                    'seen_at' => $now,
                ];
                $offer = $apply ? $supplier->offers()->create($attributes) : new SupplierOffer($attributes);
                $offer->supplier_id = $supplier->id;
                $created++;
            } else {
                if ((float) $offer->cost !== $row['cost']) {
                    $costChanged++;
                    $costChanges->push(['name' => $offer->name, 'old' => (float) $offer->cost, 'new' => $row['cost']]);
                }

                $attributes = ['cost' => $row['cost'], 'quantity' => $row['quantity'], 'in_price' => true, 'seen_at' => $now];
                $apply ? $offer->update($attributes) : $offer->fill($attributes);
            }

            if (! $apply) {
                $offer->setRelation('supplier', $supplier);
                $previewOffers->push($offer);
            }

            if ($offer->product_id === null) {
                $unlinked->push(['code' => $row['code'], 'name' => $row['name'], 'cost' => $row['cost']]);
            }
        }

        if ($apply && $rows === 0) {
            throw new RuntimeException('Не применено: в прайсе не распознано ни одной позиции. Проверьте файл и выбранного поставщика.');
        }

        $vanishedQuery = $supplier->offers()
            ->where('in_price', true)
            ->when($migratedIds !== [], fn ($query) => $query->whereNotIn('id', $migratedIds))
            ->whereNotIn('supplier_code', array_map(strval(...), array_keys($seen)));
        $vanished = $apply ? $vanishedQuery->update(['in_price' => false, 'quantity' => 0]) : $vanishedQuery->count();

        $synced = $apply ? $this->sync->sync() : $this->sync->sync($previewOffers, $supplier->id);

        return new SupplierImportReport(
            rows: $rows,
            duplicates: $duplicates,
            created: $created,
            costChanged: $costChanged,
            vanished: $vanished,
            linkedByName: $linkedByName,
            unlinked: $unlinked,
            costChanges: $costChanges,
            productsAdded: $synced['added'],
            productsRepriced: $synced['repriced'],
            productsCleared: $synced['cleared'],
            codeMatches: $codeMatches,
            codeConflicts: $codeConflicts,
            approximateQuantities: $approximateQuantities,
            codeConflictOffers: $codeConflictOffers,
            codeMissing: $codeMissing,
        );
    }

    /**
     * Название товара → id, только для названий, которые на сайте встречаются
     * один раз: неоднозначные не привязываем.
     *
     * @return array<string, int>
     */
    private function productsByName(): array
    {
        return Product::query()->get(['id', 'name'])
            ->groupBy(fn (Product $product): string => SupplierPriceReader::normalizeName($product->name))
            ->filter(fn ($group): bool => $group->count() === 1)
            ->map(fn ($group): int => $group->first()->id)
            ->all();
    }
}
