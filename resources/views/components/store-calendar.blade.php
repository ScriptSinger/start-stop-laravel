<div class="box store-calendar" x-data="{
    exceptions: {{ Js::from($exceptions) }},
    start: '{{ $selected }}', end: '{{ $selected }}', mode: 'closed',
    opens: '', closes: '',
    init() { this.select(this.start) },
    select(day) {
        this.start = this.end = day;
        const hours = this.exceptions[day];
        this.mode = hours === undefined ? 'regular' : (hours === null ? 'closed' : 'custom');
        this.opens = hours?.from ?? '{{ config('shop.opening_hours.0.from') }}';
        this.closes = hours?.to ?? '{{ config('shop.opening_hours.0.to') }}';
    }
}">
    <div>
        <div class="store-calendar__heading">
            <a class="btn" href="{{ $previous }}" aria-label="Предыдущий месяц">←</a>
            <strong>{{ $month->locale('ru')->isoFormat('MMMM YYYY') }}</strong>
            <a class="btn" href="{{ $next }}" aria-label="Следующий месяц">→</a>
            <a class="btn" href="{{ $current }}">Сегодня</a>
        </div>
        <div class="store-calendar__grid">
            @foreach (['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] as $weekday)
                <span>{{ $weekday }}</span>
            @endforeach
            @for ($number = 1; $number <= $month->daysInMonth; $number++)
                @php($day = $month->day($number)->toDateString())
                @php($changed = array_key_exists($day, $exceptions))
                @php($hours = $exceptions[$day] ?? null)
                <button type="button" @if ($number === 1) style="grid-column-start: {{ $month->dayOfWeekIso }}" @endif
                    @class(['is-closed' => $changed && ! $hours, 'is-custom' => $hours])
                    @if ($day === $today) aria-current="date" @endif
                    :aria-pressed="start <= '{{ $day }}' && end >= '{{ $day }}'"
                    @click="select('{{ $day }}')">
                    {{ $number }}
                    @if ($changed)
                        <small>{{ $hours ? $hours['from'].'–'.$hours['to'] : 'Выходной' }}</small>
                    @endif
                </button>
            @endfor
        </div>
    </div>
    <div class="store-calendar__editor">
        <strong>График по времени Уфы</strong>
        <p>Обычно ежедневно с {{ config('shop.opening_hours.0.from') }} до {{ config('shop.opening_hours.0.to') }}. Выберите день в календаре или задайте период включительно.</p>
        <div class="store-calendar__pair">
            <label>С <input class="form-input" type="date" name="start" required x-model="start" @change="select($event.target.value)"></label>
            <label>По <input class="form-input" type="date" name="end" required x-model="end" :min="start"></label>
        </div>
        <label>Режим работы
            <select class="form-select" name="mode" x-model="mode">
                <option value="closed">Выходной</option>
                <option value="custom">Особые часы</option>
                <option value="regular">Обычный график</option>
            </select>
        </label>
        <div class="store-calendar__pair" x-show="mode === 'custom'" x-cloak>
            <label>Открытие <input class="form-input" type="time" name="opens_at" x-model="opens" :disabled="mode !== 'custom'" required></label>
            <label>Закрытие <input class="form-input" type="time" name="closes_at" x-model="closes" :disabled="mode !== 'custom'" required></label>
        </div>
        <p x-show="mode === 'regular'" x-cloak>После сохранения особые часы и выходные в выбранном периоде будут отменены.</p>
    </div>
</div>
