<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Jobs\SyncOrderToMetrika;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MetrikaLeadTest extends TestCase
{
    use RefreshDatabase;

    private const CONTACT = ['name' => 'Тест', 'phone' => '89870000000'];

    private const CLICK = '12345678909876543219';

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
        Http::preventStrayRequests();
        config(['services.metrika.oauth_token' => 'test-token', 'shop.metrika_counter_id' => 12345]);
    }

    private function product(): Product
    {
        return Product::query()->create(['name' => 'АКБ', 'slug' => 'akb', 'price' => 4900, 'quantity' => 3, 'status' => true]);
    }

    private function land(): void
    {
        $this->get(route('contact', ['yclid' => self::CLICK]))->assertOk();
    }

    public function test_checkout_uses_one_server_goal_without_reporting_a_purchase_on_reload(): void
    {
        Queue::fake([SyncOrderToMetrika::class]);
        $this->land();
        $this->post(route('cart.store', $this->product()));
        $this->post(route('checkout.store'), self::CONTACT + ['agree' => 1, 'delivery' => 'pickup', 'payment' => 'cash'])
            ->assertRedirect(route('checkout.success'));

        $order = Order::sole();
        $order->update(['status' => OrderStatus::Processed]);
        $order->update(['status' => OrderStatus::Cancelled]);
        $this->assertNull($order->metrika_client_id);
        $this->assertDatabaseCount('metrika_leads', 1);
        $this->assertDatabaseHas('metrika_leads', ['order_id' => $order->id, 'goal' => 'order', 'yclid' => self::CLICK]);
        Queue::assertNotPushed(SyncOrderToMetrika::class);
        $this->get(route('checkout.success'))->assertOk()->assertDontSee('data-metrika-purchase');
        $this->get(route('checkout.success'))->assertOk()->assertDontSee('data-metrika-purchase');
    }

    public function test_quick_order_and_contact_forms_suppress_browser_goals_on_both_response_paths(): void
    {
        $product = $this->product();
        $this->land();
        foreach ([
            'quick_order' => route('quick-order.store', $product),
            'callback' => route('callback.store'),
            'product_question' => route('product-question.store', $product),
        ] as $goal => $url) {
            $data = self::CONTACT + ['comment' => 'В наличии?'];
            $this->postJson($url, $data)->assertOk()->assertJsonPath('metrika_server', true);
            $redirect = $this->post($url, $data)->assertRedirect();
            $this->get($redirect->headers->get('Location'))->assertOk()
                ->assertDontSee('name="metrika-success"', false)->assertDontSee('data-metrika-purchase');
            $this->assertSame(2, DB::table('metrika_leads')->where('goal', $goal)->count());
            $this->travel(61)->seconds();
        }
    }

    public function test_remembered_cookie_preserves_crm_sync_when_missing_at_submission(): void
    {
        Queue::fake([SyncOrderToMetrika::class]);
        $this->withUnencryptedCookie('_ym_uid', '123456')->get(route('contact', ['yclid' => self::CLICK]));
        $this->postJson(route('quick-order.store', $this->product()), self::CONTACT)->assertJsonPath('metrika_server', false);

        $this->assertSame('123456', Order::sole()->metrika_client_id);
        Queue::assertPushed(SyncOrderToMetrika::class, 1);
        $this->assertDatabaseCount('metrika_leads', 0);
    }

    public function test_invalid_expired_superseded_or_unconfigured_clicks_keep_browser_tracking(): void
    {
        $url = route('callback.store');
        $this->get(route('contact', ['yclid' => '123,invalid']));
        $this->postJson($url, self::CONTACT)->assertJsonPath('metrika_server', false);
        $this->land();
        $this->travel(31)->minutes();
        $this->postJson($url, self::CONTACT)->assertJsonPath('metrika_server', false);
        $this->land();
        $this->get(route('contact', ['utm_source' => 'google']));
        $this->postJson($url, self::CONTACT)->assertJsonPath('metrika_server', false);
        $this->land();
        config(['services.metrika.oauth_token' => null]);
        $this->postJson($url, self::CONTACT)->assertJsonPath('metrika_server', false);
        $this->assertDatabaseCount('metrika_leads', 0);
    }

    public function test_upload_contains_only_the_lead_and_is_polled_without_resending(): void
    {
        Http::fakeSequence()->push(['uploading' => ['id' => 77, 'status' => 'UPLOADED']])
            ->push(['uploading' => ['id' => 77, 'status' => 'PROCESSED', 'line_quantity' => 1]]);
        $this->land();
        $this->postJson(route('quick-order.store', $this->product()), self::CONTACT)->assertOk();
        $time = now()->timestamp;
        $this->travel(15)->seconds();
        $this->artisan('metrika:send-leads')->assertSuccessful();
        $this->assertDatabaseHas('metrika_leads', ['status' => 'uploaded', 'upload_id' => '77']);
        $this->travel(6)->minutes();
        $this->artisan('metrika:send-leads')->assertSuccessful();
        $this->travel(6)->minutes();
        $this->artisan('metrika:send-leads')->assertSuccessful();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r): bool => $r->method() === 'POST'
            && str_ends_with($r->url(), '/12345/offline_conversions/upload')
            && $r->hasHeader('Authorization', 'OAuth test-token')
            && str_contains($r->body(), "Yclid,Target,DateTime\n".self::CLICK.",quick_order,{$time}\n")
            && ! str_contains($r->body(), self::CONTACT['phone'])
            && ! str_contains($r->body(), 'Revenue'));
        Http::assertSent(fn (Request $r): bool => $r->method() === 'GET' && str_ends_with($r->url(), '/uploading/77'));
        $this->assertDatabaseHas('metrika_leads', ['status' => 'processed']);
    }

    public function test_rate_limit_retries_but_an_ambiguous_post_is_never_repeated(): void
    {
        Http::fakeSequence()->pushStatus(429)->pushStatus(503);
        $this->land();
        $this->postJson(route('callback.store'), self::CONTACT)->assertOk();
        $this->travel(15)->seconds();
        $this->artisan('metrika:send-leads')->assertSuccessful();
        $this->assertDatabaseHas('metrika_leads', ['status' => 'pending']);
        $this->travel(6)->minutes();
        $this->artisan('metrika:send-leads')->assertSuccessful();
        $this->travel(6)->minutes();
        $this->artisan('metrika:send-leads')->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertDatabaseHas('metrika_leads', ['status' => 'uncertain']);
    }

    public function test_connection_failure_during_upload_requires_manual_reconciliation(): void
    {
        Http::fakeSequence()->pushFailedConnection();
        $this->land();
        $this->postJson(route('callback.store'), self::CONTACT)->assertOk();
        $this->travel(15)->seconds();
        $this->artisan('metrika:send-leads')->assertSuccessful();
        $this->travel(6)->minutes();
        $this->artisan('metrika:send-leads')->assertSuccessful();

        $this->assertDatabaseHas('metrika_leads', ['status' => 'uncertain', 'attempts' => 1, 'upload_id' => null]);
    }

    public function test_failed_status_check_only_repeats_the_lookup_and_records_missing_linkage(): void
    {
        Http::fakeSequence()->push(['uploading' => ['id' => 77, 'status' => 'PREPARED']])
            ->pushFailedConnection()
            ->push(['uploading' => ['id' => 77, 'status' => 'LINKAGE_FAILURE']]);
        $this->land();
        $this->postJson(route('callback.store'), self::CONTACT)->assertOk();
        foreach (['uploaded', 'uploaded', 'unlinked', 'unlinked'] as $status) {
            $this->travel(6)->minutes();
            $this->artisan('metrika:send-leads')->assertSuccessful();
            $this->assertDatabaseHas('metrika_leads', ['status' => $status, 'upload_id' => '77']);
        }

        $this->assertCount(1, Http::recorded(fn (Request $request): bool => $request->method() === 'POST'));
    }
}
