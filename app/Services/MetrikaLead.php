<?php

namespace App\Services;

use App\Models\CustomerRequest;
use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class MetrikaLead
{
    /** Сохраняем идентификаторы только в пределах одного визита. */
    public static function remember(Request $request, bool $newCampaign): void
    {
        if (! config('shop.metrika_counter_id')) {
            return;
        }

        $session = $request->session();
        if ($newCampaign) {
            $session->forget(['metrika.click_at', 'metrika.client']);
            if (self::validId($request->query('yclid'))) {
                $session->put('metrika.click_at', now()->timestamp);
            }
        }

        $cookie = $request->cookie('_ym_uid');
        if (self::validId($cookie)) {
            $session->put('metrika.client', ['id' => $cookie, 'seen_at' => now()->timestamp]);
        } elseif ($cookie !== null) {
            $session->forget('metrika.client');
        }
    }

    public static function clientId(Request $request): ?string
    {
        $client = $request->session()->get('metrika.client');

        return $client && $client['seen_at'] > now()->subMinutes(30)->timestamp ? $client['id'] : null;
    }

    /** Только при создании заявки. Повторный просмотр и смена статуса не создают целей. */
    public static function record(Order|CustomerRequest $lead, Request $request): bool
    {
        $counter = config('shop.metrika_counter_id');
        $click = $lead->acquisition_context['yclid'] ?? null;
        $client = $lead instanceof Order ? $lead->metrika_client_id : self::clientId($request);

        if ($client || ! self::validId($click) || ! $counter || blank(config('services.metrika.oauth_token'))
            || $request->session()->get('metrika.click_at', 0) <= now()->subMinutes(30)->timestamp) {
            return false;
        }

        $order = $lead instanceof Order;
        $source = $order ? 'order_id' : 'customer_request_id';
        $goal = $order ? ($lead->delivery_method_code === null ? 'quick_order' : 'order') : $lead->type->value;

        $event = [
            $source => $lead->id,
            'counter_id' => (string) $counter,
            'yclid' => $click,
            'goal' => $goal,
            'occurred_at' => $lead->created_at->timestamp,
            'available_at' => now()->addSeconds(10),
        ];

        try {
            return DB::transaction(fn (): bool => DB::table('metrika_leads')->insertOrIgnore($event) === 1
                || DB::table('metrika_leads')->where($source, $lead->id)->exists());
        } catch (QueryException $exception) {
            // Сбой записи аналитики не должен мешать оформлению. Цель остаётся в браузере.
            Log::warning('metrika.lead.not_recorded', [$source => $lead->id, 'code' => $exception->getCode()]);

            return false;
        }
    }

    private static function validId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[1-9][0-9]{0,31}$/D', $id) === 1;
    }
}
