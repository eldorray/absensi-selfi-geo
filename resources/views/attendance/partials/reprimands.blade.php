{{-- Teguran yang belum diakui. $reprimands diisi view composer di AppServiceProvider. --}}
@foreach ($reprimands as $reprimand)
    <x-guru.notice tone="warn" role="alert" :title="'Teguran dari '.($reprimand->sender?->name ?? 'pimpinan')">
        <span class="g-list__desc">{{ $reprimand->created_at?->locale('id')->isoFormat('D MMM Y, HH.mm') }}</span>
        <p class="whitespace-pre-line">{{ $reprimand->message }}</p>
        <form action="{{ route('attendance.reprimands.read', $reprimand) }}" method="POST" class="mt-3">
            @csrf
            @method('PATCH')
            <button type="submit" class="g-btn g-btn--secondary g-btn--sm"><x-guru.icon name="check" /> Saya mengerti</button>
        </form>
    </x-guru.notice>
@endforeach
