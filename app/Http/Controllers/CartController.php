<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Services\Address\AddressSuggestions;
use App\Services\Cart\Cart;
use App\Services\Cart\CartLine;
use App\Support\Price;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CartController extends Controller
{
    public function state(Request $request, Cart $cart): JsonResponse
    {
        return $this->cartResponse($cart, $request->boolean('checkout'))->header('Cache-Control', 'no-store');
    }

    public function index(Request $request, Cart $cart, AddressSuggestions $addressSuggestions): View
    {
        $lines = $cart->lines();
        SEOTools::setTitle('Оформление заказа');

        return view('cart', [
            'lines' => $lines,
            'total' => $cart->total($lines),
            'savings' => $cart->savings($lines),
            'promoSnapshot' => $cart->promoSnapshot($lines),
            'isPickupOnly' => $cart->isPickupOnly($lines),
            ...$this->checkoutWarnings($cart, $lines, initial: true),
            'contact' => $this->checkoutContact($request->user()),
            'addressSuggestionsEnabled' => $addressSuggestions->isEnabled(),
        ]);
    }

    /**
     * Контактные данные вошедшего покупателя для формы оформления: чтобы не
     * вводить заново то, что он уже указал при регистрации. Имя в профиле одной
     * строкой — делим по первому пробелу на имя и фамилию, как в форме.
     *
     * @return array{name: string, lastname: string, phone: string, email: string}
     */
    private function checkoutContact(?Authenticatable $user): array
    {
        if (! $user instanceof Customer) {
            return ['name' => '', 'lastname' => '', 'phone' => '', 'email' => ''];
        }

        [$name, $lastname] = array_pad(explode(' ', trim((string) $user->name), 2), 2, '');

        return [
            'name' => $name,
            'lastname' => trim($lastname),
            'phone' => (string) $user->phone,
            'email' => (string) $user->email,
        ];
    }

    /**
     * Из каталога — без перехода: на ajax-запрос отвечаем мини-корзиной для
     * окна «Корзина», как на старом сайте. Без JavaScript — переход в корзину.
     */
    public function store(Request $request, Cart $cart, Product $product): RedirectResponse|JsonResponse
    {
        abort_unless($product->canBeOrdered(), 404);

        $addedQuantity = $cart->add(
            $product,
            $this->quantity($request),
            $request->boolean('trade_in'),
        );

        if ($request->expectsJson()) {
            return $this->cartResponse($cart, $request->boolean('checkout'), $product->id, $addedQuantity);
        }

        return redirect()
            ->route('cart.index')
            ->with('status', "«{$product->name}» добавлен в корзину.");
    }

    public function update(Request $request, Cart $cart, Product $product): RedirectResponse|JsonResponse
    {
        $quantity = $this->quantity($request, min: 0);
        abort_unless($quantity === 0 || $product->canBeOrdered(), 404);

        if (($request->has('expected_state') && ! is_string($request->input('expected_state')))
            || ! $cart->update($product, $quantity, $request->boolean('trade_in'), $request->input('expected_state'))) {
            return $this->staleLine($request);
        }

        return $request->expectsJson() ? $this->cartResponse($cart, $request->boolean('checkout')) : redirect()->route('cart.index');
    }

    public function destroy(Request $request, Cart $cart, Product $product): RedirectResponse|JsonResponse
    {
        if (($request->has('expected_state') && ! is_string($request->input('expected_state')))
            || ! $cart->remove($product, $request->input('expected_state'))) {
            return $this->staleLine($request);
        }

        return $request->expectsJson() ? $this->cartResponse($cart, $request->boolean('checkout')) : redirect()->route('cart.index');
    }

    private function staleLine(Request $request): RedirectResponse|JsonResponse
    {
        $message = 'Корзина изменилась в другой вкладке. Проверьте количество и повторите действие.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 409)
            : redirect()->route('cart.index')->with('status', $message);
    }

    /**
     * @param  Collection<int, CartLine>  $lines
     * @return array{unavailableCount: int, priceChanged: bool, requiresPrepayment: bool}
     */
    private function checkoutWarnings(Cart $cart, Collection $lines, bool $initial = false): array
    {
        $unavailableCount = $cart->unavailableCount($lines);
        $priceChanged = $cart->hasPriceChanges($lines);
        if ($unavailableCount > 0) {
            $cart->discardUnavailable();
        }
        if ($initial || $priceChanged) {
            $cart->rememberPrices($lines);
        }

        return [
            'unavailableCount' => $unavailableCount,
            'priceChanged' => $priceChanged,
            'requiresPrepayment' => $cart->prepaymentProductIds($lines) !== [],
        ];
    }

    private function cartResponse(Cart $cart, bool $checkout, ?int $addedProductId = null, int $addedQuantity = 0): JsonResponse
    {
        $lines = $cart->lines();
        $total = $cart->total($lines);
        $state = [
            'count' => $lines->sum(fn (CartLine $line): int => $line->quantity),
            'products' => $lines->map(fn (CartLine $line): int => $line->product->id)->values(),
            'html' => view('partials.mini-cart', ['cartLines' => $lines, 'cartTotal' => $total])->render(),
        ];

        if ($addedQuantity > 0 && ($line = $lines->firstWhere('product.id', $addedProductId))) {
            $state['added'] = [
                'id' => (string) $line->product->id,
                'name' => $line->product->name,
                'price' => $line->unitPrice(),
                'quantity' => $addedQuantity,
            ];
        }

        if ($checkout) {
            $state['checkout'] = [
                'rows' => $lines->isEmpty() ? '' : view('partials.checkout-cart-rows', ['lines' => $lines])->render(),
                'total' => Price::format($total),
                'savings' => Price::format($cart->savings($lines)),
                'hasSavings' => $cart->savings($lines) > 0,
                'promoSnapshot' => $cart->promoSnapshot($lines),
                'pickupOnly' => $cart->isPickupOnly($lines),
                ...$this->checkoutWarnings($cart, $lines),
            ];
        }

        return response()->json($state);
    }

    private function quantity(Request $request, int $min = 1): int
    {
        $quantity = filter_var($request->input('quantity', 1), FILTER_VALIDATE_INT);

        // Мусор в поле — 1, а не удаление: ноль удаляет только когда введён явно.
        return $quantity === false ? 1 : max($min, min($quantity, Cart::MAX_QUANTITY));
    }
}
