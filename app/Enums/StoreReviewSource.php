<?php

namespace App\Enums;

enum StoreReviewSource: string
{
    case Yandex = 'yandex';
    case TwoGis = '2gis';
    case Avito = 'avito';
    case Site = 'site';
    case Other = 'other';

    public function toString(): string
    {
        return match ($this) {
            self::Yandex => 'Яндекс Карты',
            self::TwoGis => '2ГИС',
            self::Avito => 'Авито',
            self::Site => 'Сайт',
            self::Other => 'Другой источник',
        };
    }

    public function reviewsUrl(): ?string
    {
        return match ($this) {
            self::Yandex => 'https://yandex.ru/maps/org/start_stop/164124425812/reviews/',
            self::TwoGis => 'https://2gis.ru/ufa/firm/70000001081035270/tab/reviews',
            self::Avito => 'https://www.avito.ru/user/00879ee0a35e0d48bd9e9c4b8f64c853/profile/all',
            default => null,
        };
    }
}
