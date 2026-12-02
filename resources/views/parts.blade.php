@extends('layouts.app')

@push('page-styles')
    @vite(['resources/css/storefront/pages/business.css', 'resources/css/storefront/pages/parts.css'])
@endpush

@section('content')
    <div class="container business-page">
        <div class="breadcrumb-h1">
            <ul class="breadcrumb mobile">
                <li><a href="{{ route('home') }}"><i class="fa fa-home" aria-hidden="true"></i></a></li>
                <li>Магазин запчастей</li>
            </ul>
            <h1>Магазин автозапчастей</h1>
        </div>

        <section class="parts-search" aria-labelledby="parts-search-heading">
            <div class="parts-search__content">
                <p class="business-page__eyebrow">Запчасти Старт-Стоп</p>
                <h2 id="parts-search-heading">Найдите нужную деталь</h2>
                <p class="parts-search__lead">Перейдите в отдельный интернет-магазин автозапчастей Старт-Стоп, чтобы найти и заказать детали.</p>
                <form action="https://zap.start-stop.su/price_items/search" method="get" role="search" target="_blank" rel="noopener noreferrer">
                    <label for="parts-search">Артикул или название детали</label>
                    <div class="parts-search__fields">
                        <input id="parts-search" type="search" name="oem" placeholder="Например, 96341425" aria-describedby="parts-search-example" required>
                        <button class="btn btn-primary" type="submit">Найти запчасть</button>
                    </div>
                    <p id="parts-search-example" class="parts-search__hint">Например, 96341425 или масляный фильтр</p>
                    <p class="parts-search__note">Результаты откроются в новой вкладке на zap.start-stop.su. Корзина и оформление заказа в магазине запчастей работают отдельно.</p>
                </form>
                <a class="parts-search__catalog" href="https://zap.start-stop.su/" target="_blank" rel="noopener noreferrer">Открыть каталог запчастей (новая вкладка) <span aria-hidden="true">→</span></a>
            </div>
            <div class="parts-search__vin">
                <i class="fas fa-car" aria-hidden="true"></i>
                <h3>Не знаете номер детали?</h3>
                <p>Отправьте VIN-запрос на сайте запчастей, и мы поможем с подбором.</p>
                <a href="https://zap.start-stop.su/vin_queries/new#/vin-queries-new" target="_blank" rel="noopener noreferrer">Подобрать по VIN (новая вкладка) <span aria-hidden="true">→</span></a>
            </div>
        </section>

        <section class="business-page__section" aria-labelledby="parts-options-title">
            <div class="business-page__section-heading">
                <p class="business-page__eyebrow">Как мы поможем</p>
                <h2 id="parts-options-title">От поиска до выбора</h2>
            </div>
            <div class="business-page__cards">
                <div class="business-page__card"><i class="fas fa-search" aria-hidden="true"></i><h3>Поиск по артикулу</h3><p>Найдите деталь по известному номеру или названию.</p></div>
                <div class="business-page__card"><i class="fas fa-cogs" aria-hidden="true"></i><h3>Оригиналы и аналоги</h3><p>Сравните доступные варианты и выберите подходящий.</p></div>
                <div class="business-page__card"><i class="fas fa-comments" aria-hidden="true"></i><h3>Помощь с подбором</h3><p>Отправьте VIN-запрос, если нужна помощь с выбором.</p></div>
            </div>
        </section>
    </div>
@endsection
