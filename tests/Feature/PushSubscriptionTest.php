<?php

use NotificationChannels\WebPush\PushSubscription;

const PUSH_P256DH = 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM';
const PUSH_AUTH = 'tBHItJI5svbpez7KI4CCXg';

function pushPayload(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123'): array
{
    return ['endpoint' => $endpoint, 'keys' => ['p256dh' => PUSH_P256DH, 'auth' => PUSH_AUTH]];
}

test('admin and headmaster can store a push subscription', function (string $role) {
    $user = staffUser($role);

    $this->actingAs($user)->postJson(route('push-subscriptions.store'), pushPayload())->assertNoContent();

    $subscription = PushSubscription::sole();
    expect($subscription->subscribable_id)->toBe($user->id)
        ->and($subscription->endpoint)->toBe('https://fcm.googleapis.com/fcm/send/abc123')
        ->and($subscription->public_key)->toBe(PUSH_P256DH)
        ->and($subscription->auth_token)->toBe(PUSH_AUTH);
})->with(['admin', 'kepala-sekolah']);

test('a regular teacher cannot store a push subscription', function () {
    $this->actingAs(staffUser('guru'))->postJson(route('push-subscriptions.store'), pushPayload())->assertForbidden();

    expect(PushSubscription::count())->toBe(0);
});

test('guests cannot store a push subscription', function () {
    $this->postJson(route('push-subscriptions.store'), pushPayload())->assertUnauthorized();
});

test('the endpoint must belong to a known push service', function (string $endpoint) {
    $this->actingAs(staffUser('admin'))
        ->postJson(route('push-subscriptions.store'), pushPayload($endpoint))
        ->assertJsonValidationErrors('endpoint');

    expect(PushSubscription::count())->toBe(0);
})->with([
    'internal address' => 'https://169.254.169.254/latest/meta-data',
    'plain http' => 'http://fcm.googleapis.com/fcm/send/abc',
    'look-alike host' => 'https://fcm.googleapis.com.evil.test/x',
    'suffix without dot' => 'https://evilpush.apple.com.test/x',
]);

test('apple, mozilla and windows push endpoints are accepted', function (string $endpoint) {
    $this->actingAs(staffUser('admin'))->postJson(route('push-subscriptions.store'), pushPayload($endpoint))->assertNoContent();
})->with([
    'https://web.push.apple.com/QGv1',
    'https://updates.push.services.mozilla.com/wpush/v2/abc',
    'https://wns2-par02p.notify.windows.com/w/?token=abc',
]);

test('keys are required', function () {
    $this->actingAs(staffUser('admin'))
        ->postJson(route('push-subscriptions.store'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])
        ->assertJsonValidationErrors(['keys.p256dh', 'keys.auth']);
});

test('a subscription can be removed by its owner only', function () {
    $admin = staffUser('admin');
    $other = staffUser('kepala-sekolah');
    $admin->updatePushSubscription('https://fcm.googleapis.com/fcm/send/abc123', 'k', 'a');

    $this->actingAs($other)
        ->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123'])
        ->assertNoContent();
    expect(PushSubscription::count())->toBe(1);

    $this->actingAs($admin)
        ->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc123'])
        ->assertNoContent();
    expect(PushSubscription::count())->toBe(0);
});

test('the notification switch is offered to headmasters and admins once VAPID keys exist', function () {
    config(['webpush.vapid.public_key' => 'BTestPublicKey', 'webpush.vapid.private_key' => 'testPrivateKey']);

    $this->actingAs(staffUser('kepala-sekolah'))->get(route('attendance.dashboard'))
        ->assertOk()->assertSee('Notifikasi Guru Terlambat')->assertSee('BTestPublicKey');
    $this->actingAs(staffUser('admin'))->get(route('admin.dashboard'))
        ->assertOk()->assertSee('Notifikasi Guru Terlambat');
    $this->actingAs(staffUser('guru'))->get(route('attendance.dashboard'))
        ->assertOk()->assertDontSee('Notifikasi Guru Terlambat');
});

test('the notification switch is hidden while VAPID keys are missing', function () {
    config(['webpush.vapid.public_key' => null]);

    $this->actingAs(staffUser('kepala-sekolah'))->get(route('attendance.dashboard'))
        ->assertOk()->assertDontSee('Notifikasi Guru Terlambat');
});

// An already-installed PWA only gains push by picking up the new sw.js, and the
// activation button has to promote that worker before subscribing: the old one
// has no push handler.
test('the service worker shows pushes and the switch promotes a waiting worker first', function () {
    $sw = (string) file_get_contents(public_path('sw.js'));
    $toggle = (string) file_get_contents(resource_path('views/partials/push-toggle-script.blade.php'));

    expect($sw)->toContain("addEventListener('push'")->toContain("addEventListener('notificationclick'")
        ->and($toggle)->toContain('SKIP_WAITING')->toContain('pushManager.subscribe');
});

// Temuan tinjauan -------------------------------------------------------------

// Laravel melewati CSRF saat tes, jadi tombol di panel admin harus dibuktikan
// punya token untuk dikirim: tanpa meta ini POST langganan selalu 419.
test('the admin layout exposes the csrf token the notification switch sends', function () {
    config(['webpush.vapid.public_key' => 'BTestPublicKey', 'webpush.vapid.private_key' => 'testPrivateKey']);

    $this->actingAs(staffUser('admin'))->get(route('admin.dashboard'))
        ->assertOk()->assertSee('<meta name="csrf-token" content="', false);
});

test('the switch needs both VAPID keys', function () {
    config(['webpush.vapid.public_key' => 'BTestPublicKey', 'webpush.vapid.private_key' => null]);

    $this->actingAs(staffUser('kepala-sekolah'))->get(route('attendance.dashboard'))
        ->assertOk()->assertDontSee('Notifikasi Guru Terlambat');
});

test('malformed subscription keys are rejected', function (array $keys) {
    $this->actingAs(staffUser('admin'))
        ->postJson(route('push-subscriptions.store'), ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => $keys])
        ->assertUnprocessable();

    expect(PushSubscription::count())->toBe(0);
})->with([
    'garbage p256dh' => [['p256dh' => 'garbage', 'auth' => PUSH_AUTH]],
    'garbage auth' => [['p256dh' => PUSH_P256DH, 'auth' => 'x']],
]);

// Endpoint WNS (Edge/Windows) bisa melebihi 500 karakter; kolomnya 1024.
test('a long windows push endpoint is accepted', function () {
    $endpoint = 'https://wns2-par02p.notify.windows.com/w/?token='.str_repeat('a', 520);

    $this->actingAs(staffUser('admin'))->postJson(route('push-subscriptions.store'), pushPayload($endpoint))->assertNoContent();
    $this->actingAs(staffUser('admin'))->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => $endpoint])->assertNoContent();
});

test('a push the service rejects is logged', function () {
    Illuminate\Support\Facades\Log::spy();
    $report = new Minishlink\WebPush\MessageSentReport(
        new GuzzleHttp\Psr7\Request('POST', 'https://fcm.googleapis.com/fcm/send/secret-token'),
        new GuzzleHttp\Psr7\Response(403),
        false,
        'Forbidden',
    );

    event(new NotificationChannels\WebPush\Events\NotificationFailed($report, new PushSubscription, new NotificationChannels\WebPush\WebPushMessage));

    Illuminate\Support\Facades\Log::shouldHaveReceived('warning')
        ->withArgs(fn (string $message, array $context) => $context['status'] === 403 && $context['host'] === 'fcm.googleapis.com' && ! str_contains(json_encode($context), 'secret-token'))
        ->once();
});

test('the switch re-registers an existing subscription and refreshes the worker before subscribing', function () {
    $script = (string) file_get_contents(resource_path('views/partials/push-toggle-script.blade.php'));

    expect($script)->toContain('registration.update()')->toContain('this.send(\'POST\', existing.toJSON())');
});
