<?php

namespace App\Services\Supplier;

use App\Models\SupplierOffer;
use Illuminate\Support\Collection;

class SupplierCodeMigrationPreview
{
    /**
     * @param  Collection<int, SupplierOffer>  $offers
     * @param  iterable<array{code: string, name: string}>  $rows
     * @return array{matched: Collection<int, array{offer: SupplierOffer, code: string}>, ambiguous: Collection<int, SupplierOffer>, missing: Collection<int, SupplierOffer>}
     */
    public function inspect(Collection $offers, iterable $rows): array
    {
        $legacy = $offers->filter(fn (SupplierOffer $offer): bool => $offer->supplier_code === SupplierPriceReader::normalizeName($offer->name));
        $legacyByName = $legacy->groupBy(fn (SupplierOffer $offer): string => SupplierPriceReader::normalizeName($offer->name));
        $existingByCode = $offers->keyBy('supplier_code');
        $rowsByName = [];
        $codeCounts = [];

        foreach ($rows as $row) {
            $code = trim($row['code']);
            $name = SupplierPriceReader::normalizeName($row['name']);
            if ($code === '' || $name === '') {
                continue;
            }
            $rowsByName[$name][] = $code;
            $codeCounts[$code] = ($codeCounts[$code] ?? 0) + 1;
        }

        $matched = collect();
        $ambiguous = collect();
        $missing = collect();

        foreach ($legacy as $offer) {
            $name = SupplierPriceReader::normalizeName($offer->name);
            $codes = $rowsByName[$name] ?? [];
            if ($codes === []) {
                $missing->push($offer);

                continue;
            }
            if (count($codes) !== 1 || $legacyByName->get($name)->count() !== 1 || $codeCounts[$codes[0]] !== 1 || ($existingByCode->has($codes[0]) && $existingByCode->get($codes[0])->id !== $offer->id)) {
                $ambiguous->push($offer);

                continue;
            }
            $matched->push(['offer' => $offer, 'code' => $codes[0]]);
        }

        return ['matched' => $matched, 'ambiguous' => $ambiguous, 'missing' => $missing];
    }
}
