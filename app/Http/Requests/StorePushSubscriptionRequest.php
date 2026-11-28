<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\PushSubscription;

class StorePushSubscriptionRequest extends FormRequest
{
    /**
     * The server POSTs to whatever endpoint is stored here, so only the
     * browsers' own push services are accepted (no SSRF to internal hosts).
     */
    private const PUSH_HOSTS = [
        'fcm.googleapis.com',
        'push.apple.com',
        'push.services.mozilla.com',
        'notify.windows.com',
    ];

    public function authorize(): bool
    {
        return $this->user()?->canSupervise() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:'.PushSubscription::ENDPOINT_MAX_LENGTH, 'url:https', function (string $attribute, mixed $value, Closure $fail): void {
                $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));

                foreach (self::PUSH_HOSTS as $allowed) {
                    if ($host === $allowed || Str::endsWith($host, '.'.$allowed)) {
                        return;
                    }
                }

                // Logged so a real browser whose push host is missing from the
                // list above shows up instead of failing silently.
                Log::info('Endpoint web push ditolak: host tidak dikenal', ['host' => $host]);

                $fail('Layanan notifikasi perangkat ini tidak dikenali.');
            }],
            // base64url of a 65-byte P-256 point and a 16-byte secret. A
            // malformed key makes the push library throw when sending.
            'keys.p256dh' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{87}=?$/'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}={0,2}$/'],
        ];
    }
}
