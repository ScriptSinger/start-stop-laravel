<?php

namespace App\Services\Supplier;

use Illuminate\Support\Collection;

/**
 * Итог загрузки прайса поставщика. Пробный прогон показывает ожидаемые
 * изменения при условии, что данные до применения не изменятся.
 */
final readonly class SupplierImportReport
{
    /**
     * @param  Collection<int, array{code: string, name: string, cost: float}>  $unlinked  позиции без товара на сайте
     * @param  Collection<int, array{name: string, old: float, new: float}>  $costChanges
     * @param  Collection<int, array{offer_id: int, name: string, code: string, product_id: ?int}>  $codeMatches
     * @param  Collection<int, array{name: string, code: string, quantity: string}>  $approximateQuantities
     * @param  Collection<int, array{name: string, product_id: ?int}>  $codeConflictOffers
     * @param  Collection<int, array{name: string, product_id: ?int}>  $codeMissing
     */
    public function __construct(
        public int $rows,
        public int $duplicates,
        public int $created,
        public int $costChanged,
        public int $vanished,
        public int $linkedByName,
        public Collection $unlinked,
        public Collection $costChanges,
        public int $productsAdded,
        public int $productsRepriced,
        public int $productsCleared,
        public Collection $codeMatches,
        public int $codeConflicts,
        public Collection $approximateQuantities,
        public Collection $codeConflictOffers,
        public Collection $codeMissing,
    ) {}

    public function codeMatchesFingerprint(): string
    {
        return hash('sha256', json_encode($this->codeMatches->sortBy('offer_id')->values()->all(), JSON_THROW_ON_ERROR));
    }
}
