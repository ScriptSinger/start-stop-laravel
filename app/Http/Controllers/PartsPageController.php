<?php

namespace App\Http\Controllers;

use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\View\View;

class PartsPageController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): View
    {
        SEOTools::setTitle('Автозапчасти');
        SEOTools::setDescription('Поиск автозапчастей по артикулу или названию в магазине Старт-Стоп.');

        return view('parts');
    }
}
