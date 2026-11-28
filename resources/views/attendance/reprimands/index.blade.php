<x-layouts.mobile title="Teguran Guru" backUrl="{{ route('attendance.dashboard') }}">
    <x-slot:headerAction>
        <a href="{{ route('attendance.reprimands.create') }}" class="g-iconbtn" aria-label="Tulis teguran">
            <x-guru.icon name="plus" />
        </a>
    </x-slot:headerAction>

    @if (session('success'))
        <x-guru.notice tone="ok" role="status">{{ session('success') }}</x-guru.notice>
    @endif

    @if ($reprimands->isEmpty())
        <x-guru.empty icon="megaphone" title="Belum ada teguran">Teguran yang Anda kirim akan tercatat di sini</x-guru.empty>
        <x-guru.button :href="route('attendance.reprimands.create')" icon="send" class="g-btn--block">Tulis Teguran</x-guru.button>
    @else
        @foreach ($reprimands as $item)
            <article class="g-card">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="g-list__title truncate">{{ $item->user?->name }}</h2>
                        <p class="g-list__desc">{{ $item->created_at?->locale('id')->isoFormat('D MMM Y, HH.mm') }}</p>
                    </div>
                    @if ($item->read_at)
                        <x-guru.chip tone="ok">Dibaca {{ $item->read_at->locale('id')->isoFormat('D MMM, HH.mm') }}</x-guru.chip>
                    @else
                        <x-guru.chip tone="pending">Belum dibaca</x-guru.chip>
                    @endif
                </div>
                <p class="whitespace-pre-line">{{ $item->message }}</p>
                <form action="{{ route('attendance.reprimands.destroy', $item) }}" method="POST"
                    onsubmit="return confirm('Tarik teguran ini? Teguran tidak akan tampil lagi di aplikasi guru.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="g-btn g-btn--secondary g-btn--sm"><x-guru.icon name="x" /> Tarik teguran</button>
                </form>
            </article>
        @endforeach
    @endif

    @if ($reprimands->hasPages())
        <div class="g-pager">{{ $reprimands->links('pagination::simple-tailwind') }}</div>
    @endif
</x-layouts.mobile>
