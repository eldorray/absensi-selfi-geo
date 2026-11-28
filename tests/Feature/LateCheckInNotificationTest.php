<?php

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use App\Notifications\TeacherCheckedInLate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;

function lateNoticeCheckIn(User $user, AttendanceStatus $status): Attendance
{
    return Attendance::create([
        'user_id' => $user->id,
        'status' => $status,
        'image_path' => 'x.jpg',
        'check_in_lat' => -6.2,
        'check_in_long' => 106.8,
        'distance_meters' => 5,
    ]);
}

beforeEach(function () {
    Notification::fake();
    $this->withoutDefer();
    config(['webpush.vapid.public_key' => 'BTestPublicKey', 'webpush.vapid.private_key' => 'testPrivateKey']);
});

test('a late check-in notifies admins and the headmaster of the same office only', function () {
    $mi = staffOffice('MI Al Hikmah');
    $smp = staffOffice('SMP Al Hikmah');
    $admin = staffUser('admin');
    $headMi = staffUser('kepala-sekolah', $mi);
    $headSmp = staffUser('kepala-sekolah', $smp);
    $colleague = staffUser('guru', $mi);
    $teacher = staffUser('guru', $mi);

    lateNoticeCheckIn($teacher, AttendanceStatus::Late);

    Notification::assertSentTo([$admin, $headMi], TeacherCheckedInLate::class);
    Notification::assertNotSentTo([$headSmp, $colleague, $teacher], TeacherCheckedInLate::class);
});

test('an on-time check-in notifies nobody', function () {
    staffUser('admin');

    lateNoticeCheckIn(staffUser('guru'), AttendanceStatus::Present);

    Notification::assertNothingSent();
});

test('a late headmaster is reported to admins but not to themself', function () {
    $office = staffOffice('MI Al Hikmah');
    $admin = staffUser('admin');
    $head = staffUser('kepala-sekolah', $office);

    lateNoticeCheckIn($head, AttendanceStatus::Late);

    Notification::assertSentTo($admin, TeacherCheckedInLate::class);
    Notification::assertNotSentTo($head, TeacherCheckedInLate::class);
});

test('a late teacher without an office is reported to admins only', function () {
    $admin = staffUser('admin');
    $unassignedHead = staffUser('kepala-sekolah');

    lateNoticeCheckIn(staffUser('guru'), AttendanceStatus::Late);

    Notification::assertSentTo($admin, TeacherCheckedInLate::class);
    Notification::assertNotSentTo($unassignedHead, TeacherCheckedInLate::class);
});

test('nothing is sent while VAPID keys are missing', function () {
    config(['webpush.vapid.public_key' => null]);
    staffUser('admin');

    lateNoticeCheckIn(staffUser('guru'), AttendanceStatus::Late);

    Notification::assertNothingSent();
});

test('the push says who was late, when, by how much, and links to the reprimand form', function () {
    Carbon::setTestNow('2026-11-30 07:22:00'); // Senin; tanpa jadwal → 07.00 + toleransi 10 menit
    $office = staffOffice('MI Al Hikmah');
    $admin = staffUser('admin');
    $head = staffUser('kepala-sekolah', $office);
    $teacher = staffUser('guru', $office, ['name' => 'Ahmad Fauzi']);

    $notification = new TeacherCheckedInLate(lateNoticeCheckIn($teacher, AttendanceStatus::Late));
    $forAdmin = $notification->toWebPush($admin, $notification)->toArray();
    $forHead = $notification->toWebPush($head, $notification)->toArray();

    expect($notification->via($admin))->toBe([WebPushChannel::class])
        ->and($forAdmin['title'])->toBe('Guru terlambat')
        ->and($forAdmin['body'])->toBe('Ahmad Fauzi absen masuk 07.22, terlambat 12 menit · MI Al Hikmah')
        ->and($forAdmin['data']['url'])->toBe('/admin/reprimands/create?user='.$teacher->id)
        ->and($forHead['data']['url'])->toBe('/attendance/reprimands/create?user='.$teacher->id);
});

test('one recipient failing neither breaks the check-in nor silences the others', function () {
    $sent = 0;
    Notification::shouldReceive('send')->twice()->andReturnUsing(function () use (&$sent): void {
        if (++$sent === 1) {
            throw new RuntimeException('bad subscription key');
        }
    });
    staffUser('admin');
    staffUser('admin');

    $attendance = lateNoticeCheckIn(staffUser('guru'), AttendanceStatus::Late);

    expect($attendance->exists)->toBeTrue()->and($sent)->toBe(2);
});

test('nothing is sent while only one VAPID key is set', function () {
    config(['webpush.vapid.private_key' => null]);
    staffUser('admin');

    lateNoticeCheckIn(staffUser('guru'), AttendanceStatus::Late);

    Notification::assertNothingSent();
});
