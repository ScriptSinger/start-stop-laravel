@props(['values', 'compact' => false])

@php
    $isTechnology = (int) $values->first()->attribute_id === (int) config('shop.catalog.technology_attribute_id');
    if ($isTechnology && $values->contains('value', 'Ca+Ag')) {
        $values = $values->reject(fn ($value) => $value->value === 'Ca');
    }
@endphp

@if ($isTechnology)
    <span class="spec-values--technology">
        @foreach ($values as $value)
            @if (! $compact && filled($value->hint))
                <a href="{{ route('hint.value', $value) }}" rel="nofollow" class="spec-value--technology spec-hint-term" @click.prevent="$store.modal.open($el.href, @js($value->value))">{{ $value->value }}</a>
            @else
                <span class="spec-value--technology">{{ $value->value }}</span>
            @endif
        @endforeach
    </span>
@else
    @foreach ($values as $value)
        @if (! $compact && filled($value->hint))
            <a href="{{ route('hint.value', $value) }}" rel="nofollow" class="spec-hint-term" @click.prevent="$store.modal.open($el.href, @js($value->value))">{{ $value->value }}</a>@else{{ $compact ? $value->catalogCardValue() : $value->value }}@endif{{ $loop->last ? '' : ', ' }}
    @endforeach
@endif
