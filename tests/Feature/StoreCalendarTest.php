<?php

namespace Tests\Feature;

use App\Services\StoreHours;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use MoonShine\Laravel\Models\MoonshineUser;
use MoonShine\Laravel\Models\MoonshineUserRole;
use Tests\TestCase;

class StoreCalendarTest extends TestCase
{
    use RefreshDatabase;

    private const SAVE = '/admin/method/store-calendar?method=saveSchedule';

    private const PAGE = '/admin/page/store-calendar';

    public function test_new_year_closure_is_visible_until_midnight_in_ufa(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-03 18:59:00 UTC'));
        foreach (['home', 'contact'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('Сегодня закрыто. Откроемся 4 января в 10:00')
                ->assertSee('specialOpeningHoursSpecification')->assertSee('"2027-01-03":null');
        }

    }

    public function test_regular_schedule_returns_at_midnight_on_january_fourth(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-03 19:00:00 UTC'));
        $this->get(route('home'))->assertOk()->assertDontSee('Сегодня закрыто')
            ->assertDontSee('specialOpeningHoursSpecification')->assertSee('Ежедневно: 10:00–20:00');
    }

    public function test_admin_can_close_a_range_change_one_day_and_restore_regular_hours(): void
    {
        $this->actingAsAdmin();
        $this->travelTo(CarbonImmutable::parse('2027-01-31 13:00', StoreHours::TIMEZONE));
        $this->get(self::PAGE)->assertOk()->assertSee('Календарь работы')->assertSee('Сохранить график')
            ->assertSee('name="start"', false)->assertSee('date=2027-02-01');
        $period = ['start' => '2027-01-31', 'end' => '2027-02-02'];
        $this->postJson(self::SAVE, $period + ['mode' => 'closed'])->assertOk();
        $this->get(route('home'))->assertSee('Откроемся 3 февраля в 10:00');
        $this->postJson(self::SAVE, [
            'mode' => 'custom', 'start' => '2027-02-01', 'end' => '2027-02-01',
            'opens_at' => '12:30', 'closes_at' => '17:00',
        ])->assertOk();
        $this->get(route('contact'))->assertSee('Откроемся 1 февраля в 12:30');
        $this->get(self::PAGE.'?date=2027-02-01')->assertOk()->assertSee('12:30–17:00');
        $this->travelTo(CarbonImmutable::parse('2027-02-01 13:00', StoreHours::TIMEZONE));
        $this->get(route('home'))->assertSee('Сегодня 12:30–17:00');
        config(['services.chat_crm.token_hash' => hash('sha256', 'pilot')]);
        $this->withToken('pilot')->getJson('/api/v1/services')->assertOk()->assertJsonPath('data.exceptions', [
            '2027-02-01' => ['from' => '12:30', 'to' => '17:00'], '2027-02-02' => null,
        ]);
        $this->postJson(self::SAVE, $period + ['mode' => 'regular'])->assertOk();
        $this->get(route('contact'))->assertDontSee('Сегодня 12:30–17:00');
        $this->assertDatabaseMissing('store_hours_exceptions', ['day' => '2027-02-02']);
    }

    public function test_invalid_dates_and_times_cannot_change_the_calendar(): void
    {
        $this->actingAsAdmin();
        $period = ['start' => '2027-01-01', 'end' => '2027-01-02', 'mode' => 'custom'];
        $this->postJson(self::SAVE, $period)->assertJsonValidationErrors(['opens_at', 'closes_at']);
        $this->postJson(self::SAVE, $period + ['opens_at' => '16:00', 'closes_at' => '15:00'])->assertJsonValidationErrors('closes_at');
        foreach (['2026-12-31', '2027-02-30', '2029-01-01'] as $date) {
            $this->postJson(self::SAVE, ['end' => $date, 'mode' => 'regular'] + $period)->assertJsonValidationErrors('end');
        }
        $this->assertDatabaseHas('store_hours_exceptions', ['day' => '2027-01-01', 'opens_at' => null]);
    }

    public function test_guests_cannot_change_hours(): void
    {
        $this->get(self::PAGE)->assertRedirect();
        $this->post(self::SAVE, ['start' => '2027-01-01', 'end' => '2027-01-03', 'mode' => 'regular'])->assertRedirect();
        $this->assertDatabaseHas('store_hours_exceptions', ['day' => '2027-01-01']);
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(MoonshineUser::query()->create([
            'moonshine_user_role_id' => MoonshineUserRole::DEFAULT_ROLE_ID,
            'email' => 'calendar@example.test', 'name' => 'Admin', 'password' => bcrypt('secret'),
        ]), 'moonshine');
    }
}
