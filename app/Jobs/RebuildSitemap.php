<?php

namespace App\Jobs;

use App\Services\SitemapRebuild;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Throwable;

class RebuildSitemap implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public bool $failOnTimeout = true;

    public function __construct(public string $id, public string $lockOwner) {}

    public function handle(SitemapRebuild $rebuild): void
    {
        $status = $rebuild->status();
        if (($status['id'] ?? null) !== $this->id || ($status['state'] ?? null) !== 'queued') {
            $rebuild->release($this->lockOwner);

            return;
        }

        $rebuild->update($this->id, 'running', 'Пересборка выполняется');

        try {
            if (Artisan::call('sitemap:generate') !== 0) {
                throw new RuntimeException(trim(Artisan::output()) ?: 'Команда пересборки завершилась с ошибкой.');
            }

            $rebuild->update($this->id, 'completed', 'Карта сайта обновлена.');
        } finally {
            $rebuild->release($this->lockOwner);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $rebuild = app(SitemapRebuild::class);
        $message = $exception instanceof RuntimeException && (
            str_starts_with($exception->getMessage(), 'sitemap.xml не перезаписан:')
            || str_starts_with($exception->getMessage(), 'Пересборка sitemap.xml уже выполняется.')
        )
            ? $exception->getMessage()
            : 'Не удалось обновить карту сайта. Проверьте очередь и журнал ошибок.';
        $rebuild->update($this->id, 'failed', $message);
        $rebuild->release($this->lockOwner);
    }
}
