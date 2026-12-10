@if ($paginator->hasPages())
    <nav class="catalog-pages" aria-label="Страницы каталога">
        @if ($paginator->onFirstPage())
            <span class="catalog-pages__arrow" aria-hidden="true">‹</span>
        @else
            <a class="catalog-pages__arrow" href="{{ $paginator->currentPage() === 2 ? request()->fullUrlWithoutQuery('page') : $paginator->previousPageUrl() }}" rel="prev" aria-label="Предыдущая страница">‹</a>
        @endif
        <span class="catalog-pages__position">Страница {{ $paginator->currentPage() }} из {{ $paginator->lastPage() }}</span>
        @php
            $current = $paginator->currentPage();
            $last = $paginator->lastPage();
            $numbers = collect([1, $current - 1, $current, $current + 1, $last])
                ->filter(fn ($number) => $number >= 1 && $number <= $last)
                ->unique()->sort()->values();
        @endphp
        @foreach ($numbers as $number)
            @if (! $loop->first && $number - $numbers[$loop->index - 1] > 1)
                <span class="catalog-pages__number catalog-pages__ellipsis" aria-hidden="true">…</span>
            @endif
            @if ($number === $current)
                <span class="catalog-pages__number" aria-current="page">{{ $number }}</span>
            @else
                <a class="catalog-pages__number" href="{{ $number === 1 ? request()->fullUrlWithoutQuery('page') : $paginator->url($number) }}" aria-label="Страница {{ $number }}">{{ $number }}</a>
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a class="catalog-pages__arrow" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Следующая страница">›</a>
        @else
            <span class="catalog-pages__arrow" aria-hidden="true">›</span>
        @endif
    </nav>
@endif
