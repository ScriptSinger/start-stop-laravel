<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class StoreHours
{
    public const TIMEZONE = 'Asia/Yekaterinburg';

    public function __construct(private readonly Request $request) {}

    /** @return array<string, array{from: string, to: string}|null> */
    public function between(string $start, string $end): array
    {
        return DB::table('store_hours_exceptions')->whereBetween('day', [$start, $end])->orderBy('day')
            ->get()->mapWithKeys(fn (object $row): array => [$row->day => $row->opens_at === null ? null : [
                'from' => substr($row->opens_at, 0, 5),
                'to' => substr($row->closes_at, 0, 5),
            ]])->all();
    }

    /** @return array<string, array{from: string, to: string}|null> */
    public function upcoming(): array
    {
        $today = CarbonImmutable::today(self::TIMEZONE);
        if (! $this->request->attributes->has(self::class)) {
            $this->request->attributes->set(self::class, $this->between($today->toDateString(), $today->addYear()->toDateString()));
        }

        return $this->request->attributes->get(self::class);
    }

    public function save(string $start, string $end, string $mode, ?string $from, ?string $to): void
    {
        if ($mode === 'regular') {
            DB::table('store_hours_exceptions')->whereBetween('day', [$start, $end])->delete();
        } else {
            $rows = [];
            foreach (CarbonPeriod::create($start, $end) as $day) {
                $rows[] = [
                    'day' => $day->toDateString(),
                    'opens_at' => $mode === 'custom' ? $from : null,
                    'closes_at' => $mode === 'custom' ? $to : null,
                ];
            }
            DB::table('store_hours_exceptions')->upsert($rows, ['day'], ['opens_at', 'closes_at']);
        }
        $this->request->attributes->remove(self::class);
    }

    public function todayNotice(): ?string
    {
        $today = CarbonImmutable::today(self::TIMEZONE);
        $exceptions = $this->upcoming();
        $date = $today->toDateString();
        if (! array_key_exists($date, $exceptions)) {
            return null;
        }
        if ($hours = $exceptions[$date]) {
            return "Сегодня {$hours['from']}–{$hours['to']}";
        }

        $next = $today->addDay();
        while (array_key_exists($next->toDateString(), $exceptions) && $exceptions[$next->toDateString()] === null) {
            $next = $next->addDay();
        }
        $opens = $exceptions[$next->toDateString()]['from'] ?? config('shop.opening_hours.0.from');
        if (! $opens || $next->greaterThan($today->addYear()) || config('shop.opening_hours.0.schema_days') !== 'Mo-Su') {
            return 'Сегодня закрыто';
        }

        return 'Сегодня закрыто. Откроемся '.$next->locale('ru')->isoFormat('D MMMM').' в '.$opens;
    }
}
