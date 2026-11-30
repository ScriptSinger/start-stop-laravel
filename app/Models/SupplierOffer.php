<?php

namespace App\Models;

use Database\Factories\SupplierOfferFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierOffer extends Model
{
    /** @use HasFactory<SupplierOfferFactory> */
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'supplier_code',
        'name',
        'cost',
        'quantity',
        'in_price',
        'product_id',
        'seen_at',
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'quantity' => 'integer',
        'in_price' => 'boolean',
        'seen_at' => 'datetime',
    ];

    public function scopeSearchOffers(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $matches) use ($search): void {
            $matches->where(function (Builder $names) use ($search): void {
                foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                    $names->where('supplier_offers.name', 'like', '%'.addcslashes($word, '%_\\').'%');
                }
            })->orWhere('supplier_offers.supplier_code', $search);

            if (ctype_digit($search)) {
                $matches->orWhere('supplier_offers.id', (int) $search);
            }
        });
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
