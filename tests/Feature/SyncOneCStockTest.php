<?php

namespace Tests\Feature;

use App\Jobs\SyncOneCStock;
use App\Models\Product;
use App\Services\Backup\DatabaseBackup;
use App\Services\Import\OneCImportFiles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use League\Flysystem\UnableToRetrieveMetadata;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class SyncOneCStockTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "\xEF\xBB\xBFКод 1С;Наименование;Артикул;Количество;Цена\r\n";

    public function test_schedule_is_opt_in_and_dispatches_at_1205_ufa_time(): void
    {
        Queue::fake([SyncOneCStock::class]);
        $this->travelTo(Carbon::parse('2026-12-26 07:05:00', 'UTC'));
        config(['services.onec.sync_enabled' => false]);
        $this->artisan('schedule:run')->assertSuccessful();
        Queue::assertNotPushed(SyncOneCStock::class);

        config(['services.onec.sync_enabled' => true]);
        $this->artisan('schedule:run')->assertSuccessful();
        $this->travel(1)->minute();
        $this->artisan('schedule:run')->assertSuccessful();

        Queue::assertPushed(SyncOneCStock::class, 1);
        Queue::assertPushed(SyncOneCStock::class, fn (SyncOneCStock $job): bool => $job->connection === 'database');
    }

    public function test_daily_file_is_applied_once_and_appears_in_admin_history(): void
    {
        $contents = self::HEADER.'"РТ-00000789";"АКОМ";"";0;10500'."\r\n"
            .'"291";"Масло";"123";1;1'."\r\n"
            .'"302";"Ключ";"";3;'."\r\n"
            .'"999";"Новый товар";"";1;80,50';
        $this->upload($contents);
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldReceive('create')->once()->with('before-onec-import')->andReturn('backup.sql.gz'));
        $this->product('РТ-00000789');
        $this->product('291');
        $this->product('302');

        $this->runJob();

        $this->assertDatabaseHas('products', ['external_id' => 'РТ-00000789', 'quantity' => 0, 'price' => 10500]);
        $this->assertDatabaseHas('products', ['external_id' => '291', 'quantity' => 1, 'price' => 1]);
        $this->assertDatabaseHas('products', ['external_id' => '302', 'quantity' => 3, 'price' => 500]);
        $this->assertDatabaseMissing('products', ['external_id' => '999']);
        $files = app(OneCImportFiles::class);
        $entry = $files->recent()->sole();
        $this->assertSame('stock.csv', $entry['original_name']);
        $this->assertSame('Автозагрузка 1С', $entry['applied_by_name']);
        $this->assertSame(3, $entry['applied_count']);
        $this->assertSame($contents, file_get_contents($files->path($entry['id'])));

        Product::query()->where('external_id', '291')->update(['price' => 700]);
        $this->runJob();

        $this->assertDatabaseCount('onec_applications', 1);
        $this->assertDatabaseHas('products', ['external_id' => '291', 'price' => 700]);
    }

    public function test_yesterdays_file_is_retried_without_changing_the_catalogue(): void
    {
        $this->upload(self::HEADER.'291;Масло;;0;1', '2026-12-25 23:59:59');
        $this->product('291');
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldNotReceive('create'));

        $this->runJob()->assertReleased(900);

        $this->assertDatabaseHas('products', ['external_id' => '291', 'quantity' => 2, 'price' => 500]);
        $this->assertDatabaseCount('onec_applications', 0);
    }

    public function test_missing_file_raises_a_retryable_storage_error(): void
    {
        Storage::fake('onec');
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldNotReceive('create'));

        $this->expectException(UnableToRetrieveMetadata::class);
        $this->runJob();
    }

    #[DataProvider('invalidFiles')]
    public function test_invalid_file_is_rejected_before_backup_or_writes(string $contents): void
    {
        $this->upload($contents);
        $this->product('291');
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldNotReceive('create'));

        $this->runJob()->assertFailedWith(InvalidArgumentException::class);

        $this->assertSame([], Storage::disk('local')->files('onec-imports'));
        $this->assertDatabaseHas('products', ['external_id' => '291', 'quantity' => 2, 'price' => 500]);
        $this->assertDatabaseCount('onec_applications', 0);
    }

    public static function invalidFiles(): array
    {
        return [
            'empty report' => [self::HEADER],
            'unrelated format' => ["id;artikul;zagolovok;kolvo;price\n291;;Масло;0;1"],
            'truncated' => [self::HEADER.'291;Масло;;0'],
            'invalid stock' => [self::HEADER.'291;Масло;;ошибка;1'],
            'invalid price' => [self::HEADER.'291;Масло;;0;12руб'],
        ];
    }

    public function test_backup_failure_leaves_the_same_import_available_for_retry(): void
    {
        $this->upload(self::HEADER.'291;Масло;;4;120,50');
        $this->product('291');
        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldReceive('create')->once()->andThrow(new RuntimeException('Нет места')));

        try {
            $this->runJob();
            $this->fail('Ошибка резервного копирования не передана воркеру.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Нет места', $exception->getMessage());
        }

        $this->assertDatabaseHas('products', ['external_id' => '291', 'quantity' => 2, 'price' => 500]);
        $this->assertDatabaseCount('onec_applications', 0);
        $entry = app(OneCImportFiles::class)->recent()->sole();
        $this->assertNull($entry['applied_at']);

        $this->mock(DatabaseBackup::class, fn (MockInterface $backup) => $backup->shouldReceive('create')->once()->andReturn('backup.sql.gz'));
        $this->runJob();

        $this->assertDatabaseHas('onec_applications', ['import_id' => $entry['id']]);
        $this->assertDatabaseHas('products', ['external_id' => '291', 'quantity' => 4, 'price' => 120.5]);
    }

    private function upload(string $contents, string $modified = '2026-12-26 12:00:00'): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:05:00', 'Asia/Yekaterinburg'));
        Storage::fake('local');
        $disk = Storage::fake('onec');
        $disk->put('stock.csv', $contents);
        touch($disk->path('stock.csv'), Carbon::parse($modified, 'Asia/Yekaterinburg')->timestamp);
    }

    private function product(string $code): void
    {
        Product::query()->create(['name' => $code, 'slug' => 'product-'.$code, 'external_id' => $code, 'price' => 500, 'quantity' => 2]);
    }

    private function runJob(): SyncOneCStock
    {
        $job = (new SyncOneCStock)->withFakeQueueInteractions();
        $this->app->call([$job, 'handle']);

        return $job;
    }
}
