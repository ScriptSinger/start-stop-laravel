<?php

namespace App\Http\Controllers;

use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class BusinessPageController extends Controller
{
    public function __invoke(): View
    {
        SEOTools::setTitle('Для организаций');
        SEOTools::setDescription('Аккумуляторы для организаций в Уфе. Подбор АКБ для автопарков, доставка и самовывоз. Работаем по ОСНО, обмениваемся документами через ЭДО.');

        $card = 'company-card.pdf';

        return view('business', [
            'companyCardUrl' => File::isFile(public_path($card)) ? url($card) : null,
        ]);
    }
}
