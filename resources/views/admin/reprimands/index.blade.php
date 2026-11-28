<x-layouts.app title="Teguran">
    <div class="space-y-6">
        <x-admin.page-header kicker="Komunikasi" title="Teguran"
            description="Teguran tampil di beranda dan halaman absen pegawai sampai ia menekan “Saya mengerti”"
            :count="$reprimands->total() . ' teguran'">
            <a href="{{ route('admin.reprimands.create') }}"
                class="admin-button-primary inline-flex items-center gap-2 px-4 py-2 text-sm">
                <x-admin.icon name="send" />
                Tulis Teguran
            </a>
        </x-admin.page-header>

        <div class="admin-glass-panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="admin-table w-full">
                    <thead>
                        <tr>
                            <th class="px-6 py-4 text-left">Pegawai</th>
                            <th class="px-6 py-4 text-left">Teguran</th>
                            <th class="px-6 py-4 text-left">Pengirim</th>
                            <th class="px-6 py-4 text-left">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reprimands as $item)
                            <tr>
                                <td class="px-6 py-4 align-top">
                                    <p class="text-sm font-bold">{{ $item->user?->name }}</p>
                                    <span class="admin-chip mt-1 inline-block">{{ $item->user?->office?->name ?? 'Tanpa kantor' }}</span>
                                </td>
                                <td class="px-6 py-4 align-top">
                                    <p class="max-w-md whitespace-pre-line text-sm">{{ $item->message }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    <p class="text-sm">{{ $item->sender?->name }}</p>
                                    <p class="admin-muted text-xs">{{ $item->created_at?->locale('id')->isoFormat('D MMM Y, HH.mm') }}</p>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 align-top">
                                    @if ($item->read_at)
                                        <span class="admin-status-success px-3 py-1 text-xs">Dibaca {{ $item->read_at->locale('id')->isoFormat('D MMM, HH.mm') }}</span>
                                    @else
                                        <span class="admin-status-neutral px-3 py-1 text-xs">Belum dibaca</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right align-top">
                                    <form action="{{ route('admin.reprimands.destroy', $item) }}" method="POST" class="inline"
                                        x-data="{}"
                                        @submit.prevent="$dispatch('admin-confirm', {
                                            title: 'Tarik Teguran',
                                            message: @js('Tarik teguran untuk '.$item->user?->name.'? Teguran tidak akan tampil lagi di aplikasinya.'),
                                            confirmText: 'Tarik',
                                            variant: 'danger',
                                            form: $el,
                                        })">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-row-action admin-row-action-delete" title="Tarik teguran"
                                            aria-label="Tarik teguran untuk {{ $item->user?->name }}">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                </path>
                                            </svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-admin.empty-state icon="megaphone" title="Belum ada teguran"
                                        hint="Teguran yang Anda atau kepala sekolah kirim akan tercatat di sini.">
                                        <a href="{{ route('admin.reprimands.create') }}"
                                            class="admin-button-secondary inline-flex items-center px-4 py-2 text-sm">
                                            Tulis Teguran
                                        </a>
                                    </x-admin.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($reprimands->hasPages())
                <div class="admin-panel-footer">
                    {{ $reprimands->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
