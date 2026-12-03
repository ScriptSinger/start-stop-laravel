<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AttributeValue extends Model
{
    protected $fillable = [
        'attribute_id',
        'value',
        'hint',
        'guide_anchor',
        'sort_order',
    ];

    public function catalogCardValue(): string
    {
        if ((int) $this->attribute_id !== config('shop.battery_fitment.attributes.dimensions')) {
            return $this->value;
        }

        // Единица может быть в названии характеристики, которое скрыто в компактной карточке.
        return preg_replace('/(\d+\s*[xх×]\s*\d+\s*[xх×]\s*\d++)(?![\d.,]|\s*(?:мм|mm|см|cm|м|m)\b)/iu', '$1 мм', $this->value);
    }

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }
}
