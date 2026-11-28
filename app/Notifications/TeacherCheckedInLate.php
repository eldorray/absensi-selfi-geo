<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Attendance;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Models\WorkSetting;
use App\Services\LateCheckInNotifier;
use App\Support\FineCalculator;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Web push to admins and the headmaster when a teacher checks in late.
 */
class TeacherCheckedInLate extends Notification
{
    public function __construct(public readonly Attendance $attendance) {}

    /**
     * @return list<class-string>
     */
    public function via(object $notifiable): array
    {
        // Without VAPID keys there is nothing to sign the push with.
        return LateCheckInNotifier::pushConfigured() ? [WebPushChannel::class] : [];
    }

    public function toWebPush(User $notifiable, Notification $notification): WebPushMessage
    {
        /** @var User $teacher */
        $teacher = $this->attendance->user;
        $minutes = FineCalculator::lateMinutes(
            $this->attendance,
            WorkSchedule::todayFor((int) $teacher->id),
            WorkSetting::current(),
        );

        $body = sprintf('%s absen masuk %s, terlambat %d menit', $teacher->name, $this->attendance->created_at?->format('H.i'), $minutes);

        if ($teacher->office !== null) {
            $body .= ' · '.$teacher->office->name;
        }

        return (new WebPushMessage)
            ->title('Guru terlambat')
            ->body($body)
            ->tag('late-'.$this->attendance->id)
            // Relative: the mobile API may be reached on another host than the
            // PWA, and the service worker only opens same-origin pages.
            ->data(['url' => route(
                $notifiable->isAdmin() ? 'admin.reprimands.create' : 'attendance.reprimands.create',
                ['user' => $teacher->id],
                absolute: false,
            )])
            ->options(['TTL' => 43200, 'urgency' => 'high']);
    }
}
