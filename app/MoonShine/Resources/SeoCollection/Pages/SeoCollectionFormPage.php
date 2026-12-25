<?php

declare(strict_types=1);

namespace App\MoonShine\Resources\SeoCollection\Pages;

use App\Models\Category;
use App\Models\SeoCollection;
use App\MoonShine\Fields\AttributeValueOptions;
use App\MoonShine\Fields\SeoFields;
use App\MoonShine\Resources\SeoCollection\SeoCollectionResource;
use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\DependencyInjection\FieldsContract;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\Contracts\UI\FieldContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\TinyMce\Fields\TinyMce;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Preview;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;

/** @extends FormPage<SeoCollectionResource> */
class SeoCollectionFormPage extends FormPage
{
    /** @return list<ComponentContract|FieldContract> */
    protected function fields(): iterable
    {
        $item = $this->getResource()->getItem();

        return [
            Box::make([
                ID::make(),
                Text::make('Название ссылки', 'name')->required(),
                Text::make('Адрес', 'slug')->required()
                    ->hint('Часть адреса после /p/ — например, 60-ah или efb. После публикации лучше не менять.'),
                Select::make('Раздел', 'category_id')->required()->searchable()
                    ->options(Category::query()->orderBy('name')->get()->mapWithKeys(fn (Category $category): array => [$category->id => $category->pathName()])->all())
                    ->reactive(silent: true),
                SeoCollectionResource::caseTypeField($item?->case_type_ids ?? [])
                    ->searchable()->default([])
                    ->hint('Можно выбрать несколько типов корпуса и добавить характеристики. Если выбранный тип удалён или отключён, подборка пуста. Замените его или уберите из условий.')
                    ->reactive(silent: true),
                Select::make('Значения характеристик', 'attribute_value_ids')->default([])
                    ->multiple()->searchable()->options(AttributeValueOptions::make())
                    ->hint('Внутри одной характеристики подходит любое выбранное значение. Разные характеристики должны совпасть одновременно.')
                    ->reactive(silent: true),
                Preview::make('Подходит товаров', 'matching_count')
                    ->setValue($item?->exists ? $item->matchingProducts()->count() : 0)
                    ->reactive(function (FieldsContract $fields, mixed $value, FieldContract $field, array $values): FieldsContract {
                        $field->setValue($this->previewCount($values));

                        return $fields;
                    }),
                TinyMce::make('Описание', 'description')->locale('ru')->nullable(),
                Switcher::make('Включена', 'status')->default(false),
                Switcher::make('Показать ссылку в разделе', 'show_in_catalog')->default(false),
                Switcher::make('Разрешить индексацию и добавить в Sitemap', 'indexable')->default(false)
                    ->hint('Пустые подборки автоматически исключаются из Sitemap и закрываются от индексации.'),
            ]),
            Box::make('SEO', SeoFields::make('название подборки')),
        ];
    }

    /** @param array<string, mixed> $values */
    private function previewCount(array $values): int
    {
        $categoryId = $values['category_id'] ?? null;
        $ids = $values['attribute_value_ids'] ?? [];
        $caseTypeIds = $values['case_type_ids'] ?? [];

        if (! is_numeric($categoryId) || ! is_array($ids) || ! is_array($caseTypeIds)
            || ($ids === [] && $caseTypeIds === [])
            || array_filter([...$ids, ...$caseTypeIds], fn (mixed $id): bool => ! is_numeric($id))) {
            return 0;
        }

        $category = Category::query()->find($categoryId);
        if (! $category) {
            return 0;
        }

        $draft = new SeoCollection(['attribute_value_ids' => $ids, 'case_type_ids' => $caseTypeIds]);

        return $draft->setRelation('category', $category)->matchingProducts()->count();
    }

    /** @return array<string, mixed> */
    protected function rules(DataWrapperContract $item): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('seo_collections', 'slug')->where('category_id', request()->integer('category_id'))->ignore($item->getKey())],
            'case_type_ids' => ['required_without:attribute_value_ids', 'array', 'list'],
            'case_type_ids.*' => ['required', 'integer', 'distinct', Rule::exists('trade_in_types', 'id')->where('is_active', true)],
            'attribute_value_ids' => ['required_without:case_type_ids', 'array', 'list'],
            'attribute_value_ids.*' => ['required', 'integer', 'distinct', 'exists:attribute_values,id'],
            ...SeoFields::rules(),
        ];
    }
}
