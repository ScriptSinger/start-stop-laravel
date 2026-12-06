<?php

namespace App\Models;

use Database\Factories\PromoCodeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    /** @use HasFactory<PromoCodeFactory> */
    use HasFactory;

    protected $fillable = ['code', 'channel', 'discount', 'enabled', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'starts_at' => 'date', 'ends_at' => 'date'];
    }

    public function scopeActive(Builder $query): void
    {
        $today = now('Asia/Yekaterinburg')->toDateString();
        $query->where('enabled', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhereDate('starts_at', '<=', $today))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhereDate('ends_at', '>=', $today));
    }

    public function statusLabel(): string
    {
        $today = now('Asia/Yekaterinburg')->toDateString();
        if (! $this->enabled) {
            return 'На паузе';
        }
        if ($this->starts_at && $this->starts_at->toDateString() > $today) {
            return 'Запланирован';
        }
        if ($this->ends_at && $this->ends_at->toDateString() < $today) {
            return 'Завершён';
        }

        return 'Действует';
    }
}
