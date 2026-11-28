<?php

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;
use NotificationChannels\WebPush\Events\NotificationFailed;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // A push the service rejects (wrong VAPID key, quota, outage) raises no
        // exception, so without this the log would stay empty. The endpoint
        // path is the device's secret token: log the host only.
        Event::listen(NotificationFailed::class, function (NotificationFailed $event): void {
            $endpoint = $event->report->getEndpoint();

            Log::warning('Web push ditolak layanan push', [
                'status' => $event->report->getResponse()?->getStatusCode(),
                'host' => parse_url($endpoint, PHP_URL_HOST),
                'reason' => mb_substr(str_replace($endpoint, '[endpoint]', $event->report->getReason()), 0, 200),
            ]);
        });

        // Teguran yang belum diakui, untuk pop-up di beranda dan halaman absen
        // guru. Terlama dulu: pop-up menampilkannya satu per satu.
        View::composer('attendance.partials.reprimands', function (ViewInstance $view): void {
            $view->with('reprimands', auth()->user()?->reprimands()
                ->whereNull('read_at')
                ->with('sender:id,name')
                ->oldest()
                ->get() ?? collect());
        });
    }
}
