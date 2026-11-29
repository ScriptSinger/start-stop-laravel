<?php

namespace App\Services;

use App\Jobs\RebuildSitemap;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Throwable;

class SitemapRebuild
{
    private const STATUS_KEY = 'sitemap:rebuild:status';

    private const QUEUE_LOCK = 'sitemap:rebuild:queued';

    public function enqueue(): bool
    {
        $lock = Cache::lock(self::QUEUE_LOCK, 1800);
        if (! $lock->get()) {
            return false;
        }

        $id = (string) Str::uuid();
        $this->write($id, 'queued', 'Ожидает запуска');

        try {
            Queue::connection('sitemap')->pushOn('sitemap', new RebuildSitemap($id, $lock->owner()));
        } catch (Throwable $exception) {
            $this->write($id, 'failed', 'Не удалось поставить задачу в очередь.');
            $lock->release();
            throw $exception;
        }

        return true;
    }

    /** @return array{id: string, state: string, message: string, updated_at: string}|null */
    public function status(): ?array
    {
        $status = Cache::get(self::STATUS_KEY);
        if (! is_array($status)) {
            return null;
        }

        $expiry = $status['state'] === 'queued' ? 600 : 960;
        if (in_array($status['state'], ['queued', 'running'], true) && now()->diffInSeconds($status['updated_at'], true) > $expiry) {
            $status['state'] = 'failed';
            $status['message'] = 'Задача не завершилась вовремя. Проверьте очередь; повторный запуск станет доступен после освобождения блокировки.';
        }

        return $status;
    }

    public function update(string $id, string $state, string $message): void
    {
        if (Cache::get(self::STATUS_KEY.'.id') === $id) {
            $this->write($id, $state, $message);
        }
    }

    public function release(string $owner): void
    {
        Cache::restoreLock(self::QUEUE_LOCK, $owner)->release();
    }

    private function write(string $id, string $state, string $message): void
    {
        Cache::put(self::STATUS_KEY.'.id', $id, now()->addDays(7));
        Cache::put(self::STATUS_KEY, ['id' => $id, 'state' => $state, 'message' => $message, 'updated_at' => now()->toIso8601String()], now()->addDays(7));
    }
}
