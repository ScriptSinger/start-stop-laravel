<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Models\BatteryFitment;
use App\Services\CarBrandVisibility as Visibility;
use App\Services\CarLanding\CarLandingCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use MoonShine\Laravel\Http\Responses\MoonShineJsonResponse;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\FormBuilder;
use MoonShine\UI\Components\Heading;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\Select;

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
    public function updateSitemap(Request $request): MoonShineJsonResponse
    {
        abort_unless($request->isMethod('POST'), 405);
        $result = Artisan::call('sitemap:generate');

        return MoonShineJsonResponse::make()->toast(
            $result === 0 ? 'Карта сайта обновлена.' : 'Карта сайта не обновлена. Проверьте журнал и результат команды sitemap:generate.',
            $result === 0 ? ToastType::SUCCESS : ToastType::ERROR,
        );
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
            Heading::make('После сохранения обновите карту сайта. Также она пересобирается каждую ночь.', h: 6),
            ActionButton::make('Обновить sitemap.xml')->method('updateSitemap')->removeAttribute('data-async-method')->async(HttpMethod::POST)->primary(),
        ])];
    }

    /** @return list<string> */
    private function availableBrands(Visibility $visibility): array
    {
        return BatteryFitment::query()->whereNotNull('brand')->where('brand', '!=', '')
            ->distinct()->pluck('brand')->merge($visibility->disabled())->unique()->sort()->values()->all();
    }
}
