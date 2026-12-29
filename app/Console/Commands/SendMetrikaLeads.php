<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use stdClass;

#[Signature('metrika:send-leads')]
#[Description('Отправить заявки по YCLID и проверить обработку в Метрике')]
class SendMetrikaLeads extends Command
{
    public function handle(): int
    {
        $counter = config('shop.metrika_counter_id');
        $token = config('services.metrika.oauth_token');
        if (! $counter || blank($token)) {
            return self::SUCCESS;
        }

        // После прерывания POST без номера загрузки повтор небезопасен.
        $stale = DB::table('metrika_leads')->where('status', 'sending')->where('available_at', '<=', now());
        (clone $stale)->whereNotNull('upload_id')->update(['status' => 'uploaded']);
        $stale->whereNull('upload_id')->update(['status' => 'uncertain']);

        $leads = DB::table('metrika_leads')
            ->where('counter_id', (string) $counter)
            ->whereIn('status', ['pending', 'uploaded'])
            ->where('available_at', '<=', now())
            ->orderBy('available_at')->orderBy('id')->limit(20)->get();

        foreach ($leads as $lead) {
            $this->send($lead, $token);
        }

        return self::SUCCESS;
    }

    private function send(stdClass $lead, string $token): void
    {
        $row = DB::table('metrika_leads')->where('id', $lead->id);
        $claimed = (clone $row)->where('status', $lead->status)->where('attempts', $lead->attempts)
            ->update(['status' => 'sending', 'attempts' => $lead->attempts + 1, 'available_at' => now()->addMinutes(2)]);
        if (! $claimed) {
            return;
        }

        $url = 'https://api-metrika.yandex.net/management/v1/counter/'.rawurlencode($lead->counter_id).'/offline_conversions';
        $http = Http::withToken($token, 'OAuth')->withoutRedirecting()->connectTimeout(3)->timeout(10);
        $upload = $lead->upload_id;
        $status = $upload ? 'uploaded' : 'uncertain';
        try {
            if ($upload) {
                $response = $http->get($url.'/uploading/'.$upload);
            } else {
                $csv = "Yclid,Target,DateTime\n{$lead->yclid},{$lead->goal},{$lead->occurred_at}\n";
                $response = $http->attach('file', $csv, 'leads.csv', ['Content-Type' => 'text/csv'])->post($url.'/upload');
            }

            $id = (string) $response->json('uploading.id');
            if ($response->successful() && preg_match('/^[1-9][0-9]{0,31}$/D', $id) && (! $upload || $id === $upload)) {
                $upload = $id;
                $status = match ($response->json('uploading.status')) {
                    'PROCESSED' => $response->json('uploading.line_quantity') === 0 ? 'failed' : 'processed',
                    'LINKAGE_FAILURE' => 'unlinked',
                    default => 'uploaded',
                };
            } elseif ($response->status() === 429) {
                $status = $upload ? 'uploaded' : 'pending';
            } elseif ($response->clientError() && $response->status() !== 408) {
                $status = 'failed';
            }
        } catch (ConnectionException) {
            // При таймауте повторяем только проверку уже известной загрузки.
        }

        if ($status === 'pending' && $lead->attempts >= 3) {
            $status = 'failed';
        }
        if ($status === 'uploaded' && $lead->attempts >= 47) {
            $status = 'uncertain';
        }

        $row->where('status', 'sending')->update([
            'upload_id' => $upload, 'status' => $status, 'available_at' => now()->addMinutes(5),
        ]);
        if (in_array($status, ['failed', 'uncertain', 'unlinked'], true)) {
            Log::warning('metrika.lead', ['id' => $lead->id, 'status' => $status]);
        }
    }
}
