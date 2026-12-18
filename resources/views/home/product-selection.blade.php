{{-- Подборка товаров (модуль uni_five_in_one_v2). --}}
@if ($products->isNotEmpty())
    @php($moduleClass = 'five-in-one-'.$selection->value)
    @php($link = $selection->headingLink())
    <div class="heading section-heading">
        <span class="section-heading__eyebrow">{{ $selection->eyebrow() }}</span>
        <span class="section-heading__title">{{ $selection->toString() }}@if ($link) <a href="{{ route('category.show', $link['category']) }}" class="heading__link">{{ $link['title'] }}</a>@endif</span>
    </div>
    <div class="tab-content">
        <div class="tab-pane active">
            <div @class(['uni-module home-product-selection', $moduleClass, 'home-product-selection--'.$products->count() => $products->count() < 4]) data-home-selection>
                <div class="uni-module__wrapper">
                    @foreach ($products as $product)
                        @include('partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif
