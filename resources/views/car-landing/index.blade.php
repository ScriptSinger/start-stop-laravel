@extends('layouts.app')

{{-- Все марки с посадочными страницами: вход в «Аккумулятор для <модель>». --}}
@section('content')
    <div class="container car-landing">
        <div class="breadcrumb-h1">
            <ul class="breadcrumb mobile">
                <li><a href="{{ route('home') }}"><i class="fa fa-home"></i></a></li>
                <li>Аккумуляторы по марке автомобиля</li>
            </ul>
            <h1>Аккумуляторы по марке автомобиля</h1>
        </div>
        <p class="car-landing__intro">Выберите марку и модель автомобиля. У разных поколений и двигателей могут отличаться размеры батареи и расположение клемм. Перед покупкой сверьте их со своей АКБ.</p>
        @if ($popularModels)
            <nav class="car-landing__generations-nav" aria-label="Популярные модели автомобилей">
                @foreach ($popularModels as $model)
                    <a class="car-landing__chip" href="{{ $model->url() }}">{{ $model->fullName() }}</a>
                @endforeach
            </nav>
        @endif
        <ul class="car-landing__brands">
            @foreach ($brands as $brand)
                <li>
                    <a href="{{ route('car-landing.brand', $brand->slug) }}">
                        <img src="{{ $logos[$brand->slug] }}" alt="{{ $brand->name }}" loading="lazy" width="48" height="48" />
                        <span class="car-landing__model-name">{{ $brand->name }}</span>
                        <span class="car-landing__model-meta">{{ $modelCounts[$brand->slug] }} <x-plural :count="$modelCounts[$brand->slug]" forms="модель|модели|моделей" /></span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection
