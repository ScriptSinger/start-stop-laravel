<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\SeoCollection;

use App\Models\SeoCollection;
use App\MoonShine\Resources\Concerns\ResetsPageOutOfRange;
use App\MoonShine\Resources\SeoCollection\Pages\SeoCollectionDetailPage;
use App\MoonShine\Resources\SeoCollection\Pages\SeoCollectionFormPage;
use App\MoonShine\Resources\SeoCollection\Pages\SeoCollectionIndexPage;
use MoonShine\Contracts\Core\PageContract;
use MoonShine\Laravel\Resources\ModelResource;
use MoonShine\Support\Enums\SortDirection;

/**
 * Подборки товаров по значениям характеристик.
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
