<?php

namespace App\Http\Middleware;

use App\Models\PromoCode;
use App\Services\MetrikaLead;
use App\Services\Seo\TrackingParams;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RememberStorefrontPromo
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $findActive = static fn (string $code): ?PromoCode => PromoCode::query()->active()->where('code', $code)->first();

        $incoming = $request->query('promo');
        $code = is_string($incoming) ? mb_strtoupper(trim($incoming)) : '';
        $session = $request->session();
        $tracking = array_filter(TrackingParams::from($request), fn ($value) => is_string($value) && strlen($value) <= 500);
        unset($tracking['promo']);
        $newCampaign = $request->isMethod('GET') && $tracking !== [];
        MetrikaLead::remember($request, $newCampaign);
        if ($newCampaign) {
            $session->put('acquisition_context', $tracking);
        } elseif (! $session->has('acquisition_context') && $session->has('storefront_promo_tracking')) {
            $session->put('acquisition_context', $session->get('storefront_promo_tracking'));
        }
        $request->attributes->set('acquisition_context', $session->get('acquisition_context', []));

        $incomingPromo = $request->isMethod('GET') && $code !== '' ? $findActive($code) : null;
        if ($incomingPromo) {
            $request->attributes->set('show_promo_on_landing', true);
            $session->put('storefront_promo', $code);
        }

        $savedCode = $session->get('storefront_promo');
        $promo = $incomingPromo ?? (is_string($savedCode) && $savedCode !== '' ? $findActive($savedCode) : null);
        if ($savedCode && ! $promo) {
            $session->forget('storefront_promo');
        }
        if ($promo) {
            $request->attributes->set('promo_context', [
                'code' => $promo->code,
                'channel' => $promo->channel,
                'discount' => $promo->discount,
                'tracking' => $session->get('acquisition_context', $session->get('storefront_promo_tracking', [])),
            ]);
        }

        return $next($request);
    }
}
