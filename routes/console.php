<?php

use App\Jobs\SyncOneCStock;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('metrika:send-leads')->everyMinute()->withoutOverlapping(10)->runInBackground();

Schedule::job(SyncOneCStock::class)
    ->dailyAt('12:05')->timezone(SyncOneCStock::TIMEZONE)
    ->when(fn (): bool => config('services.onec.sync_enabled'));

// Ночной пересчёт посадочных «Аккумулятор для …» в кеш — до карты сайта, она их использует.
Schedule::command('car-landings:refresh')->dailyAt('03:00')->timezone('Asia/Yekaterinburg')->withoutOverlapping()
    ->onFailure(fn () => Log::error('Ночной пересчёт посадочных «Аккумулятор для …» не выполнен.'));

// Ночной расчёт «спроса без ассортимента» для панели.
Schedule::command('assortment:gaps')->dailyAt('03:30')->timezone('Asia/Yekaterinburg')->withoutOverlapping()
    ->onFailure(fn () => Log::error('Ночной расчёт «спроса без ассортимента» не выполнен.'));

// Ночная пересборка public/sitemap.xml из базы (контейнер scheduler в docker-compose).
Schedule::command('sitemap:generate')->dailyAt('03:15')->timezone('Asia/Yekaterinburg')->withoutOverlapping()
    ->onFailure(fn () => Log::error('Ночная пересборка sitemap.xml не выполнена.'));

// Ночная пересборка public/yml.xml — YML-фид для Яндекса (Бизнес «Товары», Маркет, Директ).
Schedule::command('feed:generate')->dailyAt('03:45')->timezone('Asia/Yekaterinburg')->withoutOverlapping()
    ->onFailure(fn () => Log::error('Ночная пересборка yml.xml не выполнена.'));

// Ночная выгрузка для автозагрузки Авито в отдельный бакет Яндекс S3 (диск avito).
Schedule::command('avito:export --disk=avito --path=avito.xlsx')->dailyAt('04:00')->timezone('Asia/Yekaterinburg')->withoutOverlapping()
    ->onFailure(fn () => Log::error('Ночная выгрузка для Авито в S3 не выполнена — см. вывод avito:export.'));

// Ночная резервная копия базы с проверкой и ротацией (config/backup.php).
Schedule::command('db:backup')->dailyAt('02:30')->timezone('Asia/Yekaterinburg')->withoutOverlapping()
    ->onFailure(fn () => Log::critical('Ночная резервная копия базы не снята — см. вывод db:backup.'));

Schedule::command('reviews:copy-media')->hourly()->withoutOverlapping()
    ->onFailure(fn () => Log::error('Не удалось скопировать некоторые изображения отзывов в медиа-хранилище.'));

Schedule::command('media:scan-unused')->dailyAt('04:30')->timezone('Asia/Yekaterinburg')->withoutOverlapping()
    ->onFailure(fn () => Log::error('Не удалось проверить неиспользуемые медиафайлы.'));
