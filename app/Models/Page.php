<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    public const LEGACY_DELIVERY_SLUG = 'delivery';

    public const DELIVERY_SLUG = 'dostavka-i-oplata';

    protected $fillable = [
        'title',
        'heading',
        'meta_title',
        'meta_description',
        'slug',
        'description',
        'show_in_top',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'show_in_top' => 'boolean',
        'status' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public static function canonicalSlug(string $slug): string
    {
        return $slug === self::LEGACY_DELIVERY_SLUG ? self::DELIVERY_SLUG : $slug;
    }
}
