<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class WhatsAppGateway
{
    public function enabled(): bool
    {
        return (bool) config('services.whatsapp.enabled')
            && filled($this->endpoint())
            && filled(config('services.whatsapp.token'));
    }

    public function send(?string $phone, string $message): bool
    {
        $target = $this->normalizePhone($phone);

        if (! $this->enabled() || $target === '') {
            return false;
        }

        try {
            $response = Http::withHeaders($this->headers())
                ->acceptJson()
                ->timeout((int) config('services.whatsapp.timeout', 10))
                ->post($this->endpoint(), $this->payload($target, $message));
        } catch (Throwable $exception) {
            Log::warning('WhatsApp gateway tidak dapat dihubungi.', [
                'target' => $target,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }

        if ($response->failed()) {
            Log::warning('WhatsApp gateway menolak pesan.', [
                'target' => $target,
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 300),
            ]);

            return false;
        }

        return true;
    }

    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return $this->countryCode().substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return $this->countryCode().$digits;
        }

        return $digits;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        $token = (string) config('services.whatsapp.token');

        return match ($this->driver()) {
            'fonnte', 'wablas' => ['Authorization' => $token],
            default => ['Authorization' => 'Bearer '.$token],
        };
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $target, string $message): array
    {
        return match ($this->driver()) {
            'fonnte' => array_filter([
                'target' => $target,
                'message' => $message,
                'countryCode' => $this->countryCode(),
            ]),
            'wablas' => array_filter([
                'phone' => $target,
                'message' => $message,
            ]),
            default => array_filter([
                'to' => $target,
                'message' => $message,
                'sender' => config('services.whatsapp.sender'),
            ]),
        };
    }

    private function driver(): string
    {
        return (string) config('services.whatsapp.driver', 'generic');
    }

    private function endpoint(): string
    {
        $configured = (string) config('services.whatsapp.endpoint');

        if ($configured !== '') {
            return $configured;
        }

        return match ($this->driver()) {
            'fonnte' => 'https://api.fonnte.com/send',
            'wablas' => 'https://console.wablas.com/api/send-message',
            default => '',
        };
    }

    private function countryCode(): string
    {
        return (string) config('services.whatsapp.country_code', '62');
    }
}
