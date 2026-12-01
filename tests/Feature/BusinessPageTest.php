<?php

namespace Tests\Feature;

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BusinessPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_page_shows_contact_options_and_order_steps(): void
    {
        $this->get(route('business'))
            ->assertOk()
            ->assertSee('<h1>Для организаций</h1>', false)
            ->assertSee('Как сделать заказ')
            ->assertSee('href="tel:+'.preg_replace('/\D/', '', config('shop.phone')).'"', false)
            ->assertSee('href="mailto:'.config('shop.email').'"', false);
    }

    public function test_business_customers_can_request_requisites_when_the_card_is_unavailable(): void
    {
        File::partialMock()->shouldReceive('isFile')->with(public_path('company-card.pdf'))->andReturn(false);

        $this->get(route('business'))
            ->assertSeeTextInOrder(['Условия для организаций', 'Работаем по ОСНО', 'Общая система налогообложения', 'Используем ЭДО', 'Электронный обмен документами'])
            ->assertSee('mailto:'.config('shop.email').'?subject='.rawurlencode('Запрос карточки предприятия'), false)
            ->assertDontSeeText('Скачать карточку предприятия');
    }

    public function test_business_customers_can_download_the_published_card(): void
    {
        File::partialMock()->shouldReceive('isFile')->with(public_path('company-card.pdf'))->andReturn(true);

        $this->get(route('business'))
            ->assertSee('href="'.url('company-card.pdf').'" download', false)
            ->assertSeeText('Скачать карточку предприятия (PDF)')
            ->assertDontSeeText('Запросить карточку предприятия по почте');
    }

    public function test_footer_links_to_business_page(): void
    {
        MenuItem::query()->create(['location' => MenuLocation::Footer, 'title' => 'Информация']);

        $this->get(route('home'))
            ->assertSeeInOrder(['Информация', 'Для организаций', 'Наши контакты'])
            ->assertSee('href="'.route('business').'"', false);
    }

    public function test_header_links_to_business_page(): void
    {
        $this->get(route('home'))
            ->assertSeeInOrder(['id="menu2"', 'href="'.route('business').'"', 'Для организаций'], false);
    }

    public function test_top_menu_marks_the_open_page_as_current(): void
    {
        $this->get(route('business'))
            ->assertSee('menu__level-1-li is-active', false)
            ->assertSeeInOrder(['href="'.route('business').'"', 'aria-current="page"'], false);

        $this->get(route('home'))->assertDontSee('aria-current="page"', false);
    }

    public function test_header_has_car_selection_button_that_leads_to_a_working_page(): void
    {
        $this->get(route('home'))
            ->assertSee('class="btn btn-primary header-pick" href="'.route('car-landing.index').'"', false);

        $this->get(route('car-landing.index'))->assertOk();
    }
}
