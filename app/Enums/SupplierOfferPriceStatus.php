<?php

namespace App\Enums;

use MoonShine\Support\Enums\Color;

enum SupplierOfferPriceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';

    public static function fromPresence(bool $inPrice): self
    {
        return $inPrice ? self::Present : self::Absent;
    }

    public function toString(): string
    {
        return match ($this) {
            self::Present => 'В прайсе',
            self::Absent => 'Нет в прайсе',
        };
    }

    public function getColor(): Color
    {
        return match ($this) {
            self::Present => Color::GREEN,
            self::Absent => Color::GRAY,
        };
    }
}
