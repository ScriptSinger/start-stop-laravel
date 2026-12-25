<?php

namespace Database\Factories;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\SeoCollection;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SeoCollection> */
class SeoCollectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => fn () => Category::query()->create(['name' => fake()->unique()->word()])->id,
            'name' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(),
            'attribute_value_ids' => fn () => [Attribute::query()->create(['name' => fake()->word()])
                ->values()->create(['value' => fake()->word()])->id],
        ];
    }
}
