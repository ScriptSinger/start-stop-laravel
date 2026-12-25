<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\SeoCollection;

use App\Models\SeoCollection;
use App\Models\TradeInType;
use App\MoonShine\Resources\Concerns\ResetsPageOutOfRange;
use App\MoonShine\Resources\SeoCollection\Pages\SeoCollectionDetailPage;
use App\MoonShine\Resources\SeoCollection\Pages\SeoCollectionFormPage;
use App\MoonShine\Resources\SeoCollection\Pages\SeoCollectionIndexPage;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\SortDirection;
use MoonShine\UI\Fields\Select;

/**
 * Подборки товаров по типам корпуса и характеристикам.
 *
 * @extends ModelResource<SeoCollection, SeoCollectionIndexPage, SeoCollectionFormPage, SeoCollectionDetailPage>
 */
class SeoCollectionResource extends ModelResource
{
    use ResetsPageOutOfRange;

    protected string $model = SeoCollection::class;

    protected string $title = 'SEO-подборки';

    protected string $column = 'name';

    protected string $sortColumn = 'id';

    protected SortDirection $sortDirection = SortDirection::DESC;

    /**
     * @var list<string>
     */
    protected array $with = ['category'];

    /** @param list<int|string> $selected */
    public static function caseTypeField(array $selected = []): Select
    {
        $options = TradeInType::query()->ordered()->get(['id', 'code', 'is_active'])
            ->filter(fn (TradeInType $type): bool => $type->is_active || in_array($type->id, $selected))
            ->mapWithKeys(fn (TradeInType $type): array => [
                $type->id => $type->is_active ? $type->code : $type->code.' (отключён)',
            ])->all();

        foreach ($selected as $id) {
            $options[$id] ??= "Удалённый тип №{$id}";
        }

        return Select::make('Тип корпуса', 'case_type_ids')->multiple()->options($options);
    }

    /**
     * @return list<class-string<PageContract>>
     */
    protected function pages(): array
    {
        return [
            SeoCollectionIndexPage::class,
            SeoCollectionFormPage::class,
            SeoCollectionDetailPage::class,
        ];
    }
}
