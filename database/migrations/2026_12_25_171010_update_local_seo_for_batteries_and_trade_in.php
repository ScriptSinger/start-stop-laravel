<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CATEGORY = [
        'heading' => ['Автомобильные аккумуляторы', 'Автомобильные аккумуляторы в Уфе'],
        'meta_title' => ['Аккумуляторы в Уфе | Старт-Стоп', 'Купить автомобильный аккумулятор в Уфе — цены | Старт-Стоп'],
        'meta_description' => [
            'Аккумуляторы в Уфе. Широкий ассортимент. Выгодные цены. Гарантия качества. Удобный поиск и подбор по параметрам. Профессиональная помощь в выборе.',
            'Сравните цены и наличие автомобильных аккумуляторов в Уфе. Выберите АКБ по ёмкости, полярности и размерам. Самовывоз, доставка по городу и скидка при обмене.',
        ],
    ];

    private const TRADE_IN = [
        'heading' => ['Скидка при сдаче старого аккумулятора', 'Обмен старого аккумулятора на новый в Уфе'],
        'meta_title' => ['Старт-Стоп | Скидка на новый аккумулятор', 'Обмен старого аккумулятора на новый в Уфе | Старт-Стоп'],
        'meta_description' => [
            null,
            'Сдайте старый аккумулятор при покупке нового в магазине «Старт-Стоп» в Уфе. Узнайте размер скидки по типу АКБ и сравните цены с обменом и без него.',
        ],
    ];

    public function up(): void
    {
        $this->replaceFields('categories', 'akkumulyatori', self::CATEGORY);
        $this->replaceFields('pages', 'trade-in', self::TRADE_IN);
    }

    public function down(): void
    {
        $this->replaceFields('categories', 'akkumulyatori', self::CATEGORY, reverse: true);
        $this->replaceFields('pages', 'trade-in', self::TRADE_IN, reverse: true);
    }

    /**
     * Сохраняем индивидуальные правки редактора и при обновлении, и при откате.
     *
     * @param  array<string, array{?string, string}>  $fields
     */
    private function replaceFields(string $table, string $slug, array $fields, bool $reverse = false): void
    {
        foreach ($fields as $column => [$old, $new]) {
            DB::table($table)->where('slug', $slug)
                ->where($column, $reverse ? $new : $old)
                ->update([$column => $reverse ? $old : $new]);
        }
    }
};
