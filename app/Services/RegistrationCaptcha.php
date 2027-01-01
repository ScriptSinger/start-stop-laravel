<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class RegistrationCaptcha
{
    private const RETRY = 'Не удалось пройти проверку. Нажмите «Продолжить» ещё раз.';

    private const UNAVAILABLE = 'Проверка временно недоступна. Попробуйте зарегистрироваться чуть позже.';

    public function __construct(private readonly Request $request) {}

    public function verify(mixed $token): void
    {
        $siteKey = config('services.smartcaptcha.site_key');
        $secret = config('services.smartcaptcha.secret_key');

        if (blank($siteKey) && blank($secret)) {
            return;
        }

        if (blank($siteKey) || blank($secret)) {
            Log::error('SmartCaptcha: для регистрации нужны оба ключа.');
            throw ValidationException::withMessages(['smart-token' => self::UNAVAILABLE]);
        }

        if (! is_string($token) || blank($token) || strlen($token) > 8192) {
            throw ValidationException::withMessages(['smart-token' => self::RETRY]);
        }

        try {
            $response = Http::asForm()->withoutRedirecting()->connectTimeout(2)->timeout(5)
                ->post('https://smartcaptcha.cloud.yandex.ru/validate', [
                    'secret' => $secret,
                    'token' => $token,
                    'ip' => $this->request->ip(),
                ]);
        } catch (ConnectionException) {
            Log::warning('SmartCaptcha: нет соединения.');
            throw ValidationException::withMessages(['smart-token' => self::UNAVAILABLE]);
        }

        if (! $response->ok() || ! in_array($response->json('status'), ['ok', 'failed'], true)) {
            Log::warning('SmartCaptcha: неожиданный ответ.', ['status' => $response->status()]);
            throw ValidationException::withMessages(['smart-token' => self::UNAVAILABLE]);
        }

        if ($response->json('status') !== 'ok' || $response->json('host') !== $this->request->getHttpHost()) {
            throw ValidationException::withMessages(['smart-token' => self::RETRY]);
        }
    }
}
