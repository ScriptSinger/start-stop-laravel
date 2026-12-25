<?php

namespace Database\Seeders;

use App\Models\AttributeValue;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BatterySeoCollectionsSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::query()->where('slug', 'akkumulyatori')->where('status', true)->sole();

        DB::transaction(function () use ($category): void {
            $this->create($category, 'Емкость', '60 Ah', [
                'slug' => '60-ah',
                'name' => 'Аккумуляторы 60 А·ч',
                'heading' => 'Автомобильные аккумуляторы 60 А·ч в Уфе',
                'meta_title' => 'Купить аккумулятор 60 А·ч в Уфе — цены | Старт-Стоп',
                'meta_description' => 'Аккумуляторы ёмкостью 60 А·ч в Уфе. Сравните цены, пусковой ток и размеры, выберите полярность и проверьте наличие в магазине «Старт-Стоп».',
                'description' => '<p>Здесь собраны аккумуляторы ёмкостью ровно 60 А·ч. Перед покупкой сравните размеры корпуса и расположение клемм со старой батареей. В фильтрах можно уточнить полярность и выбрать производителя.</p>',
            ]);
            $this->create($category, 'Технология', 'EFB', [
                'slug' => 'efb',
                'name' => 'Аккумуляторы EFB',
                'heading' => 'Аккумуляторы EFB в Уфе',
                'meta_title' => 'Купить аккумулятор EFB в Уфе — цены | Старт-Стоп',
                'meta_description' => 'Автомобильные аккумуляторы EFB в Уфе. Подберите ёмкость, сравните пусковой ток, цены и наличие в магазине «Старт-Стоп».',
                'description' => '<p>В этой подборке собраны батареи с технологией EFB. Если в вашем автомобиле установлена система «Старт-стоп», сверьте тип батареи с требованиями производителя автомобиля. Затем подберите ёмкость, размеры корпуса и полярность.</p>',
            ]);
        });
    }

    /** @param array<string, string> $content */
    private function create(Category $category, string $attribute, string $value, array $content): void
    {
        $condition = AttributeValue::query()->whereRelation('attribute', 'name', $attribute)
            ->where('value', $value)->sole();

        $collection = $category->seoCollections()->firstOrCreate(['slug' => $content['slug']], [
            ...$content,
            'attribute_value_ids' => [$condition->id],
            'status' => true,
            'indexable' => true,
            'show_in_catalog' => true,
        ]);

        $count = $collection->matchingProducts()->count();
        if ($collection->wasRecentlyCreated && $count === 0) {
            throw new \RuntimeException("Нет товаров для подборки {$collection->name}");
        }

        $this->command?->info("{$collection->name} — {$count} товаров");
    }
}
