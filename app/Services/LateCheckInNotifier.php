<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use App\Notifications\TeacherCheckedInLate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Tells admins and the headmaster that someone checked in late.
 */
final class LateCheckInNotifier
{
    /**
     * Every admin, plus the headmaster of the late user's own office. The late
     * user is never told about themself.
     *
     * @return Collection<int, User>
     */
    public function recipients(User $teacher): Collection
    {
        return User::query()
            ->whereKeyNot($teacher->id)
            ->where(function (Builder $query) use ($teacher): void {
                $query->whereHas('role', fn (Builder $role) => $role->where('is_admin', true));

                // A user without an office has no headmaster: do not match
                // headmasters who are themselves unassigned.
                if ($teacher->office_id !== null) {
                    $query->orWhere(fn (Builder $head) => $head
                        ->where('office_id', $teacher->office_id)
                        ->whereHas('role', fn (Builder $role) => $role->where('slug', 'kepala-sekolah')));
                }
            })
            ->get();
    }

    /**
     * Web push needs both VAPID keys: the public one for browsers to subscribe
     * with, the private one to sign what the server sends.
     */
    public static function pushConfigured(): bool
    {
        return filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key'));
    }

    /**
     * Never throws: a push that cannot be sent must not undo a check-in. Each
     * recipient is sent on its own so one broken subscription cannot silence
     * the people after it.
     */
    public function notify(Attendance $attendance): void
    {
        try {
            $teacher = $attendance->user;
            $recipients = $teacher instanceof User ? $this->recipients($teacher) : [];
        } catch (Throwable $e) {
            report($e);

            return;
        }

        foreach ($recipients as $recipient) {
            try {
                Notification::send($recipient, new TeacherCheckedInLate($attendance));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
