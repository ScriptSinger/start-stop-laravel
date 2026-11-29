<?php

namespace Tests\Unit;

use App\Models\SupplierOffer;
use App\Services\Supplier\SupplierCodeMigrationPreview;
use PHPUnit\Framework\TestCase;

class SupplierCodeMigrationPreviewTest extends TestCase
{
    public function test_only_unique_names_and_codes_are_offered_for_review(): void
    {
        $offers = collect([
            $this->offer(1, 'alpha 60', 'Alpha  60'),
            $this->offer(2, 'beta 70', 'Beta 70'),
            $this->offer(3, 'gamma 80', 'Gamma 80'),
            $this->offer(4, 'delta 90', 'Delta 90'),
            $this->offer(5, '1234', 'Existing code'),
            $this->offer(6, 'epsilon 100', 'Epsilon 100'),
        ]);
        $rows = [
            ['code' => '100', 'name' => ' ALPHA 60 '],
            ['code' => '200', 'name' => 'Beta 70'],
            ['code' => '201', 'name' => 'Beta 70'],
            ['code' => '300', 'name' => 'Gamma 80'],
            ['code' => '300', 'name' => 'Other product'],
            ['code' => '1234', 'name' => 'Epsilon 100'],
        ];

        $result = (new SupplierCodeMigrationPreview)->inspect($offers, $rows);

        $this->assertSame([['offer' => $offers[0], 'code' => '100']], $result['matched']->all());
        $this->assertSame([2, 3, 6], $result['ambiguous']->pluck('id')->all());
        $this->assertSame([4], $result['missing']->pluck('id')->all());
        $this->assertSame('alpha 60', $offers[0]->supplier_code);
    }

    private function offer(int $id, string $code, string $name): SupplierOffer
    {
        $offer = new SupplierOffer(['supplier_code' => $code, 'name' => $name]);
        $offer->id = $id;

        return $offer;
    }
}
