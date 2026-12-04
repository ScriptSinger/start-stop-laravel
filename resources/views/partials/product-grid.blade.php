{{-- Список товаров с «Показать еще», пагинацией и подписью «Показано с … по …»
     (каталог, поиск, подбор АКБ). Ожидает $products (paginator) и $columnClass. --}}
<div data-product-grid data-next-url="{{ $products->nextPageUrl() }}" data-next-count="{{ min($products->perPage(), $products->total() - $products->lastItem()) }}" data-total="{{ $products->total() }}" x-data="showMore(@js($products->nextPageUrl()), {{ min($products->perPage(), $products->total() - $products->lastItem()) }}, {{ $products->total() }})">
    <div class="products-block row row-flex" x-ref="products">
        @foreach ($products as $product)
            <div class="product-layout product-grid grid-view {{ $columnClass }}">
                @include('partials.product-card', ['product' => $product, 'eager' => $loop->index < 4])
            </div>
        @endforeach
    </div>

    @if ($products->hasMorePages())
        <div class="catalog-load-more" x-show="nextUrl">
            <button type="button" class="catalog-load-more__button" @click="load" :disabled="loading" x-text="loading ? 'Загрузка…' : moreLabel">Показать ещё {{ min($products->perPage(), $products->total() - $products->lastItem()) }} <x-plural :count="min($products->perPage(), $products->total() - $products->lastItem())" forms="товар|товара|товаров" /></button>
        </div>
    @endif
    <div x-ref="pagination">{{ $products->onEachSide(1)->links('partials.catalog-pagination') }}</div>
    <div class="pagination-text" x-ref="paginationText" aria-live="polite">Показано {{ $products->count() }} из {{ $products->total() }} товаров</div>
</div>
