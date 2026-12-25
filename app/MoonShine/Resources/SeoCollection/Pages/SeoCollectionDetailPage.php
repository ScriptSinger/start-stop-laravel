<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\SeoCollection\Pages;

use App\Models\SeoCollection;
use App\MoonShine\Resources\Category\CategoryResource;
use App\MoonShine\Resources\SeoCollection\SeoCollectionResource;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\DetailPage;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

/**
 * @extends DetailPage<SeoCollectionResource>
 */
class SeoCollectionDetailPage extends DetailPage
{
    /**
     * @return list<FieldContract>
     */
    protected function fields(): iterable
    {
        return [
            ID::make(),
            BelongsTo::make('Раздел', 'category', resource: CategoryResource::class),
            Text::make('Название', 'name'),
            Text::make('Адрес', 'slug'),
            SeoCollectionResource::caseTypeField($this->getResource()->getItem()?->case_type_ids ?? []),
            Preview::make('Товаров', 'matching_count', fn (SeoCollection $item): int => $item->matchingProducts()->count()),
            Preview::make('Включена', 'status')->boolean(),
            Preview::make('В каталоге', 'show_in_catalog')->boolean(),
            Preview::make('Индексация', 'indexable')->boolean(),
            Text::make('Заголовок H1', 'heading'),
            Text::make('Meta title', 'meta_title'),
            Textarea::make('Meta description', 'meta_description'),
        ];
    }
}
