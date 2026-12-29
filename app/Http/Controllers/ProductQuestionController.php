<?php

namespace App\Http\Controllers;

use App\Enums\CustomerRequestType;
use App\Http\Requests\ProductQuestionRequest;
use App\Jobs\SendCustomerRequestToTelegram;
use App\Models\CustomerRequest;
use App\Models\Product;
use App\Services\MetrikaLead;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * «Задать вопрос» на странице товара (вкладка «Вопрос-ответ»): заявка
 * «Вопрос о товаре» в админке, ответ — по телефону.
 */
class ProductQuestionController extends Controller
{
    public function create(Request $request, Product $product): View
    {
        abort_unless($product->status, 404);

        SEOTools::setTitle('Вопрос о товаре');

        return view($request->ajax() ? 'product-question.form' : 'product-question.page', ['product' => $product]);
    }

    public function store(ProductQuestionRequest $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_unless($product->status, 404);

        $customerRequest = CustomerRequest::query()->create([
            'type' => CustomerRequestType::ProductQuestion,
            'product_id' => $product->id,
            ...$request->validated(),
            'promo_context' => $request->attributes->get('promo_context'),
            'acquisition_context' => $request->attributes->get('acquisition_context') ?: null,
        ]);

        if (filled(config('services.telegram.bot_token')) && filled(config('services.telegram.chat_id'))) {
            SendCustomerRequestToTelegram::dispatch($customerRequest->id)->afterCommit();
        }

        $message = 'Спасибо за вопрос! Мы перезвоним и ответим.';

        $serverTracked = MetrikaLead::record($customerRequest, $request);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'metrika_server' => $serverTracked])
            : redirect()->route('product.show', $product)->with('status', $message)->with('metrika_success', $serverTracked ? null : 'product_question');
    }
}
