{{-- Teguran yang belum diakui, sebagai pop-up modal yang melayang di atas halaman.
     Muncul setiap halaman dimuat sampai guru menekan "Saya mengerti"; "Tutup" (atau
     Esc) hanya menyembunyikannya untuk kali ini. Satu per satu, yang terlama dulu.
     $reprimands diisi view composer di AppServiceProvider. --}}
@php($reprimand = $reprimands->first())

@if ($reprimand)
    <dialog class="g-dialog g-reprimand" x-data x-init="$el.showModal()" aria-labelledby="judul-teguran" aria-describedby="isi-teguran">
        <div class="flex items-start gap-3">
            <span class="g-list__icon g-list__icon--attn"><x-guru.icon name="alert" /></span>
            <div class="min-w-0">
                <h2 id="judul-teguran" class="g-display text-xl font-semibold">Teguran dari {{ $reprimand->sender?->name ?? 'pimpinan' }}</h2>
                <p class="g-list__desc">{{ $reprimand->created_at?->locale('id')->isoFormat('D MMM Y, HH.mm') }}</p>
            </div>
        </div>

        <p id="isi-teguran" class="mt-4 whitespace-pre-line">{{ $reprimand->message }}</p>

        @if ($reprimands->count() > 1)
            <p class="g-list__desc mt-2">{{ $reprimands->count() - 1 }} teguran lain menunggu setelah ini.</p>
        @endif

        <div class="mt-5 flex gap-2">
            <button type="button" class="g-btn g-btn--secondary" @click="$el.closest('dialog').close()">Tutup</button>
            <form action="{{ route('attendance.reprimands.read', $reprimand) }}" method="POST" class="flex-1">
                @csrf
                @method('PATCH')
                <button type="submit" class="g-btn g-btn--primary g-btn--block">Saya mengerti</button>
            </form>
        </div>
    </dialog>
@endif
