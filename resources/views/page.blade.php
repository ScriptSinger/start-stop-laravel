@extends('layouts.app')

@if (str_contains($content, 'trade-in-table'))
    @push('page-styles')
        @vite('resources/css/storefront/pages/price-table.css')
    @endpush
@endif

{{-- Разметка — 1:1 с information/information.twig темы UniShop2 старого сайта. --}}
@section('content')
    <div class="container">
        <div class="breadcrumb-h1">
            <ul class="breadcrumb mobile">
                <li><a href="{{ route('home') }}"><i class="fa fa-home"></i></a></li>
                <li>{{ $page->title }}</li>
            </ul>
            <h1>{{ $page->heading ?: $page->title }}</h1>
        </div>
        <div class="row">
            <div id="content" class="col-sm-12">
                <div class="article_description uni-wrapper">
                    @if ($page->slug === config('shop.trade_in.page_slug'))
                        <p>Выберите <a href="{{ route('category.show', 'akkumulyatori') }}">новый аккумулятор</a> и нажмите «С обменом» в карточке товара.
                            Чтобы сравнить цены, переключитесь на «Без обмена». Возьмите старую батарею с собой в магазин по адресу {{ config('shop.address') }}.</p>
                    @endif
                    {!! $content !!}
                </div>
                @if (in_array($page->slug, config('shop.pages_with_contacts'), true))
                    <div class="content-bottom">
                        @include('home.reviews')
                        @include('home.contacts')
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
