<?php

namespace App\Jobs;

use App\Services\Import\OneCImportFiles;
use App\Services\Import\OneCModeration;
use App\Services\Import\OneCPriceReader;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class SyncOneCStock implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const TIMEZONE = 'Asia/Yekaterinburg';

    private const FILE = 'stock.csv';

    public int $tries = 8;

    public int $backoff = 900;

    public int $uniqueFor = 10800;

    public int $timeout = 75;

    public function __construct()
    {
        $this->onConnection('database');
    }

    public function handle(OneCPriceReader $reader, OneCImportFiles $files, OneCModeration $moderation): void
    {
        $disk = Storage::disk('onec');
        $modified = $disk->lastModified(self::FILE);
        $now = now(self::TIMEZONE);
        if ($modified < $now->copy()->startOfDay()->timestamp || $modified > $now->timestamp) {
            if ($this->attempts() < $this->tries) {
                $this->release($this->backoff);

                return;
            }

            throw new RuntimeException('Сегодняшняя выгрузка stock.csv из 1С не поступила.');
        }

        $size = $disk->size(self::FILE);
        if ($size === 0 || $size > 20 * 1024 * 1024) {
            throw new RuntimeException('Файл stock.csv пуст или превышает 20 МБ.');
        }

        $contents = $disk->get(self::FILE);
        if ($contents === null || strlen($contents) !== $size || $modified !== $disk->lastModified(self::FILE)) {
            throw new RuntimeException('Файл stock.csv изменился или скачан не полностью.');
        }

        try {
            $reader->validateStock($contents);
        } catch (InvalidArgumentException $exception) {
            $this->fail($exception);

            return;
        }

        $id = $files->storeStock($contents, $modified);
        if ($id === null) {
            return;
        }

        $count = $moderation->apply($id, 'onec', 'Автозагрузка 1С');
        Log::info('Применена выгрузка 1С из Object Storage.', ['import_id' => $id, 'updated' => $count]);
    }
}
