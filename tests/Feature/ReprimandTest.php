<?php

use App\Models\Reprimand;
use App\Models\User;

function reprimand(User $teacher, User $sender, string $message = 'Mohon hadir tepat waktu.'): Reprimand
{
    return Reprimand::create(['user_id' => $teacher->id, 'sender_id' => $sender->id, 'message' => $message]);
}

// --- Mengirim ---------------------------------------------------------------

test('admin can reprimand any teacher', function () {
    $admin = staffUser('admin');
    $teacher = staffUser('guru', staffOffice('SMP Al Hikmah'));

    $this->actingAs($admin)
        ->post(route('admin.reprimands.store'), ['user_id' => $teacher->id, 'message' => 'Mohon hadir tepat waktu.'])
        ->assertRedirect(route('admin.reprimands.index'));

    $saved = Reprimand::sole();
    expect($saved->user_id)->toBe($teacher->id)
        ->and($saved->sender_id)->toBe($admin->id)
        ->and($saved->message)->toBe('Mohon hadir tepat waktu.')
        ->and($saved->read_at)->toBeNull();
});

test('headmaster can reprimand a teacher of their own office', function () {
    $office = staffOffice('MI Al Hikmah');
    $head = staffUser('kepala-sekolah', $office);
    $teacher = staffUser('guru', $office);

    $this->actingAs($head)
        ->post(route('attendance.reprimands.store'), ['user_id' => $teacher->id, 'message' => 'Mohon hadir tepat waktu.'])
        ->assertRedirect(route('attendance.reprimands.index'));

    expect(Reprimand::sole()->sender_id)->toBe($head->id);
});

test('headmaster cannot reprimand outside their office, an admin, or themself', function () {
    $head = staffUser('kepala-sekolah', staffOffice('MI Al Hikmah'));
    $targets = [
        staffUser('guru', staffOffice('SMP Al Hikmah')),
        staffUser('guru'),
        staffUser('admin', $head->office),
        $head,
    ];

    foreach ($targets as $target) {
        $this->actingAs($head)
            ->post(route('attendance.reprimands.store'), ['user_id' => $target->id, 'message' => 'Teguran'])
            ->assertForbidden();
    }

    expect(Reprimand::count())->toBe(0);
});

// `user_id: true` lolos aturan integer sebagai 1; otorisasi harus memeriksa id yang sama.
test('a boolean user_id cannot smuggle a reprimand past the office check', function () {
    $firstUser = staffUser('admin');
    $head = staffUser('kepala-sekolah', staffOffice('MI Al Hikmah'));
    expect($firstUser->id)->toBe(1);

    $this->actingAs($head)
        ->postJson(route('attendance.reprimands.store'), ['user_id' => true, 'message' => 'Teguran'])
        ->assertForbidden();

    expect(Reprimand::count())->toBe(0);
});

test('admin cannot reprimand another admin', function () {
    $this->actingAs(staffUser('admin'))
        ->post(route('admin.reprimands.store'), ['user_id' => staffUser('admin')->id, 'message' => 'Teguran'])
        ->assertForbidden();
});

test('a regular teacher cannot send or list reprimands', function () {
    $teacher = staffUser('guru', staffOffice('MI Al Hikmah'));
    $colleague = staffUser('guru', $teacher->office);

    $this->actingAs($teacher)->get(route('attendance.reprimands.index'))->assertForbidden();
    $this->actingAs($teacher)->get(route('attendance.reprimands.create'))->assertForbidden();
    $this->actingAs($teacher)
        ->post(route('attendance.reprimands.store'), ['user_id' => $colleague->id, 'message' => 'Teguran'])
        ->assertForbidden();
    $this->actingAs($teacher)->get(route('admin.reprimands.index'))->assertRedirect(route('attendance.dashboard'));

    expect(Reprimand::count())->toBe(0);
});

test('the message is required and capped at 500 characters', function (string $message) {
    $admin = staffUser('admin');
    $teacher = staffUser('guru');

    $this->actingAs($admin)
        ->post(route('admin.reprimands.store'), ['user_id' => $teacher->id, 'message' => $message])
        ->assertSessionHasErrors('message');
})->with(['empty' => '', 'too long' => str_repeat('a', 501)]);

test('an unknown recipient is a validation error', function () {
    $this->actingAs(staffUser('admin'))
        ->post(route('admin.reprimands.store'), ['user_id' => 999999, 'message' => 'Teguran'])
        ->assertSessionHasErrors('user_id');
});

test('the create form only offers people the sender may reprimand and preselects the one from the push', function () {
    $office = staffOffice('MI Al Hikmah');
    $head = staffUser('kepala-sekolah', $office);
    $own = staffUser('guru', $office, ['name' => 'Ahmad Fauzi']);
    staffUser('guru', staffOffice('SMP Al Hikmah'), ['name' => 'Budi Santoso']);
    staffUser('admin', $office, ['name' => 'Citra Admin']);

    $this->actingAs($head)->get(route('attendance.reprimands.create', ['user' => $own->id]))
        ->assertOk()
        ->assertSee('Ahmad Fauzi')
        ->assertSee('value="'.$own->id.'" selected', false)
        ->assertDontSee('Budi Santoso')
        ->assertDontSee('Citra Admin');

    $this->actingAs(staffUser('admin'))->get(route('admin.reprimands.create', ['user' => $own->id]))
        ->assertOk()
        ->assertSee('Ahmad Fauzi')
        ->assertSee('Budi Santoso')
        ->assertDontSee('Citra Admin')
        ->assertSee('value="'.$own->id.'" selected', false);
});

// --- Daftar & menarik -------------------------------------------------------

test('headmaster only lists the reprimands they sent, admin lists all', function () {
    $office = staffOffice('MI Al Hikmah');
    $head = staffUser('kepala-sekolah', $office);
    $admin = staffUser('admin');
    $teacher = staffUser('guru', $office);
    reprimand($teacher, $head, 'Teguran kepala sekolah');
    reprimand($teacher, $admin, 'Teguran admin');

    $this->actingAs($head)->get(route('attendance.reprimands.index'))
        ->assertOk()->assertSee('Teguran kepala sekolah')->assertDontSee('Teguran admin');
    $this->actingAs($admin)->get(route('admin.reprimands.index'))
        ->assertOk()->assertSee('Teguran kepala sekolah')->assertSee('Teguran admin')->assertSee('Belum dibaca');
});

test('a reprimand can be withdrawn by its sender or an admin, not by another headmaster', function () {
    $office = staffOffice('MI Al Hikmah');
    $head = staffUser('kepala-sekolah', $office);
    $otherHead = staffUser('kepala-sekolah', $office);
    $teacher = staffUser('guru', $office);

    $first = reprimand($teacher, $head);
    $this->actingAs($otherHead)->delete(route('attendance.reprimands.destroy', $first))->assertForbidden();
    $this->actingAs($teacher)->delete(route('attendance.reprimands.destroy', $first))->assertForbidden();
    expect(Reprimand::count())->toBe(1);

    $this->actingAs($head)->delete(route('attendance.reprimands.destroy', $first))
        ->assertRedirect(route('attendance.reprimands.index'));
    expect(Reprimand::count())->toBe(0);

    $second = reprimand($teacher, $head);
    $this->actingAs(staffUser('admin'))->delete(route('admin.reprimands.destroy', $second))
        ->assertRedirect(route('admin.reprimands.index'));
    expect(Reprimand::count())->toBe(0);
});

// --- Layar guru -------------------------------------------------------------

test('a teacher sees their unread reprimands on beranda and the check-in page', function () {
    $office = staffOffice('MI Al Hikmah');
    $head = staffUser('kepala-sekolah', $office, ['name' => 'Pak Kepala']);
    $teacher = staffUser('guru', $office);
    $colleague = staffUser('guru', $office);
    reprimand($teacher, $head, 'Sudah tiga kali terlambat pekan ini.');
    reprimand($colleague, $head, 'Teguran untuk rekan.');
    reprimand($teacher, $head, 'Teguran lama.')->update(['read_at' => now()]);

    foreach (['attendance.dashboard', 'attendance.selfie'] as $page) {
        $this->actingAs($teacher)->get(route($page))
            ->assertOk()
            ->assertSee('Teguran dari Pak Kepala')
            ->assertSee('Sudah tiga kali terlambat pekan ini.')
            ->assertSee('Saya mengerti')
            ->assertDontSee('Teguran untuk rekan.')
            ->assertDontSee('Teguran lama.');
    }
});

// Teguran tampil sebagai pop-up yang melayang di atas halaman setiap kali
// halaman dimuat, bukan sebagai kotak di dalam alur halaman.
test('the reprimand opens as a modal pop-up when the page loads', function () {
    $teacher = staffUser('guru');
    reprimand($teacher, staffUser('admin'));

    $this->actingAs($teacher)->get(route('attendance.dashboard'))
        ->assertOk()
        ->assertSee('<dialog class="g-dialog g-reprimand"', false)
        ->assertSee('x-init="$el.showModal()"', false)
        ->assertSee('aria-labelledby="judul-teguran"', false)
        ->assertSee('Tutup')
        ->assertDontSee('g-notice--warn', false);
});

test('a teacher without unread reprimands gets no pop-up', function () {
    $this->actingAs(staffUser('guru'))->get(route('attendance.dashboard'))
        ->assertOk()
        ->assertDontSee('g-reprimand', false);
});

test('several unread reprimands pop up one at a time, oldest first', function () {
    $teacher = staffUser('guru');
    $admin = staffUser('admin');
    $this->travelTo(now()->subHours(2), fn () => reprimand($teacher, $admin, 'Teguran pertama.'));
    reprimand($teacher, $admin, 'Teguran kedua.');

    $this->actingAs($teacher)->get(route('attendance.dashboard'))
        ->assertOk()
        ->assertSee('Teguran pertama.')
        ->assertDontSee('Teguran kedua.')
        ->assertSee('1 teguran lain menunggu setelah ini.');
});

test('a reprimand message is shown escaped', function () {
    $teacher = staffUser('guru');
    reprimand($teacher, staffUser('admin'), '<b>tebal</b><script>alert(1)</script>');

    $this->actingAs($teacher)->get(route('attendance.dashboard'))
        ->assertOk()
        ->assertSee('<b>tebal</b>')
        ->assertDontSee('<b>tebal</b>', false);
});

test('acknowledging a reprimand records when it was read and hides it', function () {
    $teacher = staffUser('guru');
    $item = reprimand($teacher, staffUser('admin'), 'Mohon hadir tepat waktu.');

    $this->actingAs($teacher)->from(route('attendance.dashboard'))
        ->patch(route('attendance.reprimands.read', $item))
        ->assertRedirect(route('attendance.dashboard'));

    expect($item->fresh()->read_at)->not->toBeNull();
    $this->actingAs($teacher)->get(route('attendance.dashboard'))->assertDontSee('Mohon hadir tepat waktu.');
});

test('nobody can acknowledge a reprimand addressed to someone else', function () {
    $office = staffOffice('MI Al Hikmah');
    $head = staffUser('kepala-sekolah', $office);
    $item = reprimand(staffUser('guru', $office), $head);

    foreach ([staffUser('guru', $office), $head, staffUser('admin')] as $other) {
        $this->actingAs($other)->patch(route('attendance.reprimands.read', $item))->assertForbidden();
    }

    expect($item->fresh()->read_at)->toBeNull();
});
