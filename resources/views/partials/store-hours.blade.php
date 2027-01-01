@inject('schedule', 'App\Services\StoreHours')
@php($daily = count(config('shop.opening_hours')) === 1 && config('shop.opening_hours.0.schema_days') === 'Mo-Su')
@php($notice = $daily ? $schedule->todayNotice() : null)
<span>
    <span data-regular-hours @if ($notice) hidden @endif>@foreach (config('shop.opening_hours') as $hours){{ $hours['days'] }}: {{ $hours['from'] }}–{{ $hours['to'] }}@if (! $loop->last)<br>@endif @endforeach</span>
    @if ($daily)
        <span class="{{ $statusClass ?? 'store-hours-status' }}" data-store-hours
            @if ($hideClosedStatus ?? false) data-hide-closed="true" @endif
            @if ($exceptionsOnly ?? false) data-exceptions-only="true" @endif
            data-open="{{ config('shop.opening_hours.0.from') }}" data-close="{{ config('shop.opening_hours.0.to') }}"
            data-exceptions="{{ json_encode($schedule->upcoming()) }}" @if (! $notice) hidden @endif>{{ $notice }}</span>
    @endif
</span>
