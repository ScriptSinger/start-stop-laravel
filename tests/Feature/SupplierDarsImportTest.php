<?php

namespace Tests\Feature;

use App\Enums\SupplierPriceFormat;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOffer;
use App\Services\Backup\DatabaseBackup;
use App\Services\Supplier\SupplierImportFiles;
use App\Services\Supplier\SupplierPriceImporter;
use App\Services\Supplier\SupplierPriceReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use RuntimeException;
use Tests\TestCase;

class SupplierDarsImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_reviewed_code_migration_preserves_product_and_updates_full_price(): void
    {
        $supplier = Supplier::factory()->create(['format' => SupplierPriceFormat::Dars, 'min_quantity' => 5, 'markup_percent' => 20]);
        $product = Product::query()->create(['name' => 'Alpha 60', 'slug' => 'alpha-60', 'price' => 0, 'quantity' => 0, 'status' => true]);
        $offer = SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'product_id' => $product->id, 'supplier_code' => 'акб 6ст alpha 60', 'name' => 'АКБ 6СТ Alpha 60', 'cost' => 1000, 'quantity' => 5, 'in_price' => true]);
        $gone = SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'supplier_code' => 'акб 6ст gone 70', 'name' => 'АКБ 6СТ Gone 70', 'in_price' => true, 'quantity' => 6]);
        $path = $this->price("123;A;АКБ 6СТ Alpha 60;;;1250;>50\n200;B;Зарядное устройство;;;900;9\n");
        $importer = app(SupplierPriceImporter::class);

        $preview = $importer->run($supplier, $path, false);

        $this->assertSame(1, $preview->rows);
        $this->assertSame(1, $preview->vanished);
        $this->assertSame('123', $preview->codeMatches->first()['code']);
        $this->assertSame('>50', $preview->approximateQuantities->first()['quantity']);
        $this->assertSame('акб 6ст alpha 60', $offer->fresh()->supplier_code);
        $this->assertTrue($gone->fresh()->in_price);

        try {
            $importer->run($supplier, $path, true);
            $this->fail('Коды должны подтверждаться перед записью.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('проверьте соответствия', $exception->getMessage());
        }
        $this->assertSame('акб 6ст alpha 60', $offer->fresh()->supplier_code);

        $offer->update(['product_id' => null]);
        try {
            $importer->run($supplier, $path, true, $preview->codeMatchesFingerprint());
            $this->fail('Изменённую после проверки привязку нельзя применять без повторного просмотра.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('проверьте соответствия', $exception->getMessage());
        }
        $offer->update(['product_id' => $product->id]);

        $applied = $importer->run($supplier, $path, true, $preview->codeMatchesFingerprint());
        $this->assertSame($preview->productsAdded, $applied->productsAdded);
        $this->assertSame('123', $offer->fresh()->supplier_code);
        $this->assertSame($product->id, $offer->fresh()->product_id);
        $this->assertSame(50, $offer->fresh()->quantity);
        $this->assertFalse($gone->fresh()->in_price);
        $this->assertSame(1500.0, (float) $product->fresh()->supplier_price);
    }

    public function test_conflicting_names_and_invalid_or_duplicate_codes_cannot_be_applied(): void
    {
        $supplier = Supplier::factory()->create(['format' => SupplierPriceFormat::Dars]);
        $offer = SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'supplier_code' => 'акб 6ст alpha 60', 'name' => 'АКБ 6СТ Alpha 60', 'in_price' => true]);
        $path = $this->price("123;A;АКБ 6СТ Alpha 60;;;1250;5\n124;B;АКБ 6СТ Alpha 60;;;1300;6\n");
        $importer = app(SupplierPriceImporter::class);
        $preview = $importer->run($supplier, $path, false);
        $this->assertSame(1, $preview->codeConflicts);

        try {
            $importer->run($supplier, $path, true, $preview->codeMatchesFingerprint());
            $this->fail('Неоднозначные соответствия должны блокировать запись.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('неоднозначные', $exception->getMessage());
        }
        $this->assertSame('акб 6ст alpha 60', $offer->fresh()->supplier_code);

        foreach (["123;A;АКБ 6СТ Alpha 60;;;1250;нет\n", "123;A;АКБ 6СТ Alpha 60;;;1250;5\n123;B;АКБ 6СТ Other 70;;;1300;6\n"] as $csv) {
            try {
                $importer->run($supplier, $this->price($csv), true);
                $this->fail('Некорректный прайс должен быть отклонён.');
            } catch (RuntimeException) {
                $this->assertSame('акб 6ст alpha 60', $offer->fresh()->supplier_code);
            }
        }
    }

    public function test_dars_reader_does_not_include_accessories_or_dummy_batteries(): void
    {
        $path = $this->price("1;A;АКБ 6СТ Alpha 60;;;1000;5\n2;B;АКБ МОТО Beta 12;;;1200;6\n3;C;АКБ МУЛЯЖ 6СТ;;;900;5\n4;D;Зарядное для АКБ;;;100;10\n");

        $rows = iterator_to_array(app(SupplierPriceReader::class)->offers(SupplierPriceFormat::Dars, $path));

        $this->assertSame(['1', '2'], array_column($rows, 'code'));
    }

    public function test_admin_can_review_and_apply_matching_codes(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'admin@example.com', 'name' => 'Admin', 'password' => bcrypt('secret'),
        ]), 'moonshine');
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldReceive('create')->once()->andReturn('backup.sql.gz'));
        $supplier = Supplier::factory()->create(['format' => SupplierPriceFormat::Dars]);
        $offer = SupplierOffer::factory()->create(['supplier_id' => $supplier->id, 'supplier_code' => 'акб 6ст alpha 60', 'name' => 'АКБ 6СТ Alpha 60', 'in_price' => true]);
        $response = $this->postJson('/admin/method/supplier-import?method=upload', [
            'supplier_id' => $supplier->id,
            'file' => UploadedFile::fake()->createWithContent('dars.csv', "123;A;АКБ 6СТ Alpha 60;;;1250;>50\n"),
        ])->assertOk();
        parse_str((string) parse_url($response->json('redirect'), PHP_URL_QUERY), $params);
        $id = $params['import'];

        $this->get('/admin/page/supplier-import?import='.$id)->assertSee('Соответствия прежних предложений кодам ДАРС')->assertSee('АКБ 6СТ Alpha 60')->assertDontSee('Остаток больше 50');
        $path = app(SupplierImportFiles::class)->path($id);
        $preview = app(SupplierPriceImporter::class)->run($supplier, $path, false);
        $this->postJson('/admin/method/supplier-import?method=apply', ['import' => $id, 'code_matches' => $preview->codeMatchesFingerprint()])
            ->assertOk()->assertJsonPath('messageType', 'success');

        $this->assertSame('123', $offer->fresh()->supplier_code);
        $this->assertNotNull(app(SupplierImportFiles::class)->meta($id)['applied_at']);
    }

    private function price(string $csv): string
    {
        Storage::disk('local')->put('dars.csv', $csv);

        return Storage::disk('local')->path('dars.csv');
    }
}
