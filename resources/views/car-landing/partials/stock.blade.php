<i class="car-landing__spec-icon fas fa-tags"></i>
@php
    $availability = match (true) {
        $summary['minimum_price'] !== null => 'от '.App\Support\Price::format($summary['minimum_price']),
        $summary['on_order'] > 0 => 'Под заказ',
        default => 'Нет в наличии',
    };
@endphp
<div class="car-landing__spec-value">{{ $availability }}</div>
<div class="car-landing__spec-label">
    {{ $summary['total'] }} <x-plural :count="$summary['total']" forms="вариант|варианта|вариантов" />{{ $summary['in_stock'] > 0 ? ', '.$summary['in_stock'].' в наличии' : '' }}
    @if ($summary['on_order'] > 0)
        · {{ $summary['on_order'] }} под заказ
    @endif
</div>
