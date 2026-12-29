<?php

namespace App\Http\Controllers;

use App\Enums\CustomerRequestType;
use App\Http\Requests\CallbackRequestRequest;
use App\Jobs\SendCustomerRequestToTelegram;
use App\Models\CustomerRequest;
use App\Services\MetrikaLead;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * «Заказать звонок»: окно в шапке и блок на главной. Заявка видна в админке.
 */
class CallbackRequestController extends Controller
{
    public function create(Request $request): View
    {
        SEOTools::setTitle('Заказать звонок');

        return view($request->ajax() ? 'callback.form' : 'callback.page');
    }

    public function store(CallbackRequestRequest $request): JsonResponse|RedirectResponse
    {
        $customerRequest = CustomerRequest::query()->create([
            'type' => CustomerRequestType::Callback,
            ...$request->safe()->only(['name', 'phone', 'comment']),
            'promo_context' => $request->attributes->get('promo_context'),
            'acquisition_context' => $request->attributes->get('acquisition_context') ?: null,
        ]);

        if (filled(config('services.telegram.bot_token')) && filled(config('services.telegram.chat_id'))) {
            SendCustomerRequestToTelegram::dispatch($customerRequest->id)->afterCommit();
        }

        $message = 'Спасибо! Мы перезвоним вам в рабочее время.';

        $serverTracked = MetrikaLead::record($customerRequest, $request);

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'metrika_server' => $serverTracked])
            : redirect()->route('callback.create')->with('status', $message)->with('metrika_success', $serverTracked ? null : 'callback');
    }
}
