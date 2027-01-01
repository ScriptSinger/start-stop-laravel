<?php

declare(strict_types=1);

namespace App\MoonShine\Pages;

use App\Services\StoreHours;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use MoonShine\Laravel\Http\Responses\MoonShineJsonResponse;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\UI\Components\FlexibleRender;
use MoonShine\UI\Components\FormBuilder;

#[SkipMenu]
class StoreCalendar extends Page
{
    public function getTitle(): string
    {
        return 'Календарь работы';
    }

    public function getBreadcrumbs(): array
    {
        return ['#' => $this->getTitle()];
    }

    #[AsyncMethod]
    public function saveSchedule(Request $request, StoreHours $hours): MoonShineJsonResponse
    {
        abort_unless($request->isMethod('POST'), 405);
        $data = $request->validate([
            'start' => ['bail', 'required', 'date_format:Y-m-d'],
            'end' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:start'],
            'mode' => ['required', Rule::in(['regular', 'closed', 'custom'])],
            'opens_at' => ['exclude_unless:mode,custom', 'required', 'date_format:H:i'],
            'closes_at' => ['exclude_unless:mode,custom', 'required', 'date_format:H:i', 'after:opens_at'],
        ], [
            'end.after_or_equal' => 'Конец периода не может быть раньше начала.',
            'closes_at.after' => 'Магазин должен закрываться позже открытия.',
        ]);
        $start = CarbonImmutable::parse($data['start'], StoreHours::TIMEZONE);
        if ($start->addDays(365)->lt($data['end'])) {
            throw ValidationException::withMessages(['end' => 'За один раз можно изменить не более 366 дней.']);
        }

        $hours->save($data['start'], $data['end'], $data['mode'], $data['opens_at'] ?? null, $data['closes_at'] ?? null);

        return MoonShineJsonResponse::make()->toast('График обновлён', ToastType::SUCCESS)
            ->redirect($this->getRoute(['date' => $data['start']]));
    }

    protected function components(): iterable
    {
        $today = CarbonImmutable::today(StoreHours::TIMEZONE);
        $date = request()->query('date');
        $selected = is_string($date) && validator(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->passes()
            ? CarbonImmutable::parse($date, StoreHours::TIMEZONE) : $today;
        $month = $selected->startOfMonth();
        $exceptions = app(StoreHours::class)->between($month->toDateString(), $month->endOfMonth()->toDateString());

        return [
            FormBuilder::make()->asyncMethod('saveSchedule', page: $this)->fields([
                FlexibleRender::make(view('components.store-calendar', [
                    'today' => $today->toDateString(),
                    'selected' => $selected->toDateString(),
                    'month' => $month,
                    'exceptions' => $exceptions,
                    'previous' => $this->getRoute(['date' => $month->subMonth()->toDateString()]),
                    'next' => $this->getRoute(['date' => $month->addMonth()->toDateString()]),
                    'current' => $this->getRoute(),
                ])),
            ])->submit('Сохранить график'),
        ];
    }
}
