<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Models\BatteryFitment;
use App\Services\CarBrandVisibility as Visibility;
use App\Services\CarLanding\CarLandingCatalog;
use App\Services\SitemapRebuild;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use MoonShine\Crud\Components\Fragment;
use MoonShine\Laravel\Http\Responses\MoonShineJsonResponse;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\AlpineJs;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\Enums\JsEvent;
use MoonShine\Support\Enums\ToastType;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Heading;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\Select;
use Throwable;

#[SkipMenu]
class CarBrandVisibility extends Page
{
    public function getTitle(): string
    {
        return 'Марки автомобилей';
    }

    public function getBreadcrumbs(): array
    {
        return ['#' => $this->getTitle()];
    }

    #[AsyncMethod]
    public function saveBrands(Request $request, Visibility $visibility, CarLandingCatalog $catalog): MoonShineJsonResponse
    {
        abort_unless($request->isMethod('POST'), 405);
        $data = $request->validate([
            'brands' => ['nullable', 'array'],
            'brands.*' => ['string', 'distinct', Rule::in($this->availableBrands($visibility))],
        ]);
        $brands = $data['brands'] ?? [];

        DB::transaction(function () use ($brands): void {
            DB::table('disabled_car_brands')->delete();
            DB::table('disabled_car_brands')->insert(array_map(fn (string $name): array => [
                'name' => $name, 'created_at' => now(), 'updated_at' => now(),
            ], $brands));
        });
        $catalog->invalidate();

        return MoonShineJsonResponse::make()->toast('Сохранено. Обновите карту сайта кнопкой ниже.', ToastType::SUCCESS)->redirect($this->getRoute());
    }

    #[AsyncMethod]
    public function updateSitemap(Request $request, SitemapRebuild $rebuild): MoonShineJsonResponse
    {
        abort_unless($request->isMethod('POST'), 405);
        try {
            $queued = $rebuild->enqueue();
        } catch (Throwable $exception) {
            report($exception);

            return MoonShineJsonResponse::make()->toast('Не удалось поставить задачу в очередь.', ToastType::ERROR);
        }

        return MoonShineJsonResponse::make()->toast(
            $queued ? 'Обновление поставлено в очередь.' : 'Обновление уже запланировано или выполняется.',
            $queued ? ToastType::SUCCESS : ToastType::INFO,
        )->events([AlpineJs::event(JsEvent::FRAGMENT_UPDATED, 'sitemap-status')]);
    }

    protected function components(): iterable
    {
        $visibility = app(Visibility::class);
        $brands = $this->availableBrands($visibility);

        return [Box::make('Управление марками автомобилей', [
            Heading::make('Выберите марки, которые нужно скрыть из подбора и страниц автомобилей. Остальные марки остаются включёнными.', h: 6),
            FormBuilder::make()->asyncMethod('saveBrands')->fields([
                Select::make('Отключённые марки', 'brands')
                    ->options(array_combine($brands, $brands))
                    ->multiple()->nullable()->setValue($visibility->disabled()),
            ])->submit('Сохранить'),
        ]), Box::make('Карта сайта', [
            Fragment::make($this->sitemapStatus())->name('sitemap-status')->autoUpdate(5000),
        ])];
    }

    private function sitemapStatus(): array
    {
        $status = app(SitemapRebuild::class)->status();
        $busy = $status && in_array($status['state'], ['queued', 'running'], true);
        $message = $status && $status['state'] === 'queued' ? 'В очереди' : ($status['message'] ?? '');

        return [
            Heading::make($status ? 'Статус: '.$message.' · '.Carbon::parse($status['updated_at'])->timezone(config('app.timezone'))->format('d.m.Y H:i:s') : 'Ручное обновление ещё не запускалось.', h: 6),
            $busy
                ? ActionButton::make($status['state'] === 'queued' ? 'В очереди' : 'Обновление выполняется')->customAttributes(['type' => 'button', 'disabled' => true])
                : ActionButton::make('Обновить sitemap.xml')->method('updateSitemap')->removeAttribute('data-async-method')->async(HttpMethod::POST)->primary(),
        ];
    }

    /** @return list<string> */
    private function availableBrands(Visibility $visibility): array
    {
        return BatteryFitment::query()->whereNotNull('brand')->where('brand', '!=', '')
            ->distinct()->pluck('brand')->merge($visibility->disabled())->unique()->sort()->values()->all();
    }
}
