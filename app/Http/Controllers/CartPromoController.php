<?php

namespace App\Http\Controllers;

use App\Models\PromoCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartPromoController extends Controller
{
    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        $request->session()->forget('storefront_promo');

        return $request->expectsJson()
            ? response()->json([])
            : redirect()->route('cart.index');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $input = $request->validate(['promo' => ['required', 'string', 'max:100']]);
        $code = mb_strtoupper(trim($input['promo']));
        $promo = PromoCode::query()->active()->where('code', $code)->first();

        if (! $promo) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Промокод не найден или срок его действия закончился.'], 422);
            }

            return redirect()->route('cart.index')->withErrors(['promo' => 'Промокод не найден или срок его действия закончился.'])->withInput();
        }

        $request->session()->put('storefront_promo', $promo->code);

        $message = 'Промокод применён';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'code' => $promo->code])
            : redirect()->route('cart.index')->with('promo_status', $message);
    }
}
