<?php

namespace App\Http\Controllers;

use App\Actions\PlaceOrder;
use App\Http\Requests\QuickOrderRequest;
use App\Models\Product;
use App\Services\Cart\CartLine;
use App\Services\Cart\PromoEligibility;
use App\Services\MetrikaLead;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * «Быстрый заказ» одного товара: имя и телефон, без корзины. Способ
 * получения и оплаты менеджер уточнит, когда перезвонит.
 */
class QuickOrderController extends Controller
{
    public function create(Request $request, Product $product): View
    {
        abort_unless($product->canBeOrdered(), 404);

        SEOTools::setTitle('Быстрый заказ');

        return view($request->ajax() ? 'quick-order.form' : 'quick-order.page', ['product' => $product]);
    }

    public function store(QuickOrderRequest $request, Product $product, PlaceOrder $placeOrder): JsonResponse|RedirectResponse
    {
        abort_unless($product->canBeOrdered(), 404);

        $promoAmount = (float) ($request->attributes->get('promo_context')['discount'] ?? 0);
        $eligibility = app(PromoEligibility::class);
        $order = $placeOrder->handle(
            collect([new CartLine($product, (int) ($request->validated('quantity') ?? 1), $request->boolean('trade_in'), $promoAmount, $promoAmount > 0 && $eligibility->includes($product, $eligibility->categoryIds()))]),
            delivery: null,
            payment: null,
            contact: [
                'name' => $request->validated('name'),
                'phone' => $request->validated('phone'),
                'email' => null,
                'address' => null,
                'comment' => trim('Быстрый заказ. '.$request->validated('comment')),
            ],
            customer: $request->user(),
            metrikaClientId: $request->validated('metrika_client_id'),
            promoContext: $request->attributes->get('promo_context'),
            acquisitionContext: $request->attributes->get('acquisition_context'),
        );

        $requiresPrepayment = $product->isAvailableOnOrder();
        $serverTracked = MetrikaLead::record($order, $request);
        session([
            'placed_order_id' => $order->id,
            'placed_order_server_tracked' => $serverTracked,
            'placed_order_prepayment_ids' => $requiresPrepayment ? [$product->id] : [],
        ]);

        $message = $requiresPrepayment
            ? "Спасибо! Заказ №{$order->id} принят. Менеджер позвонит и согласует с вами сумму и способ предоплаты. После предоплаты закажем товар у поставщика."
            : "Спасибо! Заказ №{$order->id} принят — менеджер перезвонит, чтобы его подтвердить.";

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'metrika_server' => $serverTracked])
            : redirect()->route('checkout.success')->with('metrika_success', $serverTracked ? null : 'quick_order');
    }
}
