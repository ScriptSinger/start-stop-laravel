<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RegistrationCaptchaTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = 'https://smartcaptcha.cloud.yandex.ru/validate';

    private const RETRY = 'Не удалось пройти проверку. Нажмите «Продолжить» ещё раз.';

    private const UNAVAILABLE = 'Проверка временно недоступна. Попробуйте зарегистрироваться чуть позже.';

    private const REGISTRATION = [
        'name' => 'Иван', 'email' => 'ivan@example.com', 'phone' => '+7 (987) 000-00-00',
        'password' => 'secret-pass', 'password_confirmation' => 'secret-pass', 'agree' => 1,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.smartcaptcha.site_key' => 'public-test-key',
            'services.smartcaptcha.secret_key' => 'private-test-key',
        ]);
        Http::preventStrayRequests();
    }

    public function test_only_registration_renders_the_widget_and_only_with_the_public_key(): void
    {
        $this->get(route('register'))->assertSee('data-registration-captcha="public-test-key"', false)
            ->assertDontSee('private-test-key');
        $this->get(route('login'))->assertDontSee('data-registration-captcha');

        config(['services.smartcaptcha.site_key' => null, 'services.smartcaptcha.secret_key' => null]);
        $this->get(route('register'))->assertDontSee('data-registration-captcha');
    }

    public function test_approved_registration_creates_customer_and_sends_verification(): void
    {
        Notification::fake();
        Http::fake([self::ENDPOINT => Http::response(['status' => 'ok', 'host' => 'start-stop.su'])]);

        $this->post('https://start-stop.su/create-account', self::REGISTRATION + ['smart-token' => 'valid'])
            ->assertRedirect(route('account'));

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->isForm() && $request['secret'] === 'private-test-key'
            && $request['token'] === 'valid' && $request['ip'] === '127.0.0.1');
        $customer = Customer::query()->sole();
        $this->assertAuthenticatedAs($customer);
        Notification::assertSentToOnce($customer, VerifyEmail::class);
    }

    #[TestWith([])]
    #[TestWith([['smart-token' => ['invalid']]])]
    public function test_rejects_missing_or_malformed_token_locally(array $extra = []): void
    {
        Notification::fake();

        $this->assertRegistrationBlocked($extra, self::RETRY);
        Http::assertNothingSent();
    }

    #[TestWith(['site_key'])]
    #[TestWith(['secret_key'])]
    public function test_incomplete_configuration_does_not_disable_verification(string $missing): void
    {
        config(['services.smartcaptcha.'.$missing => null]);
        Notification::fake();

        $this->assertRegistrationBlocked(['smart-token' => 'valid'], self::UNAVAILABLE);
        Http::assertNothingSent();
    }

    #[TestWith([['status' => 'failed'], 200, self::RETRY])]
    #[TestWith([['status' => 'ok', 'host' => 'other.example.com'], 200, self::RETRY])]
    #[TestWith([['status' => 'ok', 'host' => ''], 200, self::RETRY])]
    #[TestWith([[], 200, self::UNAVAILABLE])]
    #[TestWith([['status' => 'ok', 'host' => 'start-stop.su'], 503, self::UNAVAILABLE])]
    public function test_rejects_untrusted_verification_response(array $body, int $status, string $message): void
    {
        Notification::fake();
        Http::fake([self::ENDPOINT => Http::response($body, $status)]);

        $this->assertRegistrationBlocked(['smart-token' => 'invalid'], $message);
        Http::assertSentCount(1);
    }

    public function test_connection_failure_does_not_register_or_retry_a_single_use_token(): void
    {
        Notification::fake();
        Http::fake([self::ENDPOINT => Http::failedConnection()]);

        $this->assertRegistrationBlocked(['smart-token' => 'valid'], self::UNAVAILABLE);
        Http::assertSentCount(1);
    }

    public function test_invalid_form_does_not_consume_a_token(): void
    {
        $this->post(route('register.store'), ['name' => '', 'smart-token' => 'valid'] + self::REGISTRATION)
            ->assertSessionHasErrors(['name' => 'Укажите имя.'])
            ->assertSessionMissingInput('smart-token');
        Http::assertNothingSent();
    }

    private function assertRegistrationBlocked(array $extra, string $message): void
    {
        $this->post('https://start-stop.su/create-account', self::REGISTRATION + $extra)
            ->assertSessionHasErrors(['smart-token' => $message])
            ->assertSessionMissingInput('smart-token');

        $this->assertGuest();
        $this->assertDatabaseCount('customers', 0);
        Notification::assertNothingSent();
    }
}
