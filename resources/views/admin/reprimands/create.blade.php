<x-layouts.app title="Tulis Teguran">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-admin.page-header kicker="Komunikasi" title="Tulis Teguran"
            description="Pegawai melihatnya saat membuka beranda atau halaman absen" />

        <div class="admin-glass-panel p-6 md:p-8">
            <form action="{{ route('admin.reprimands.store') }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label for="user_id" class="admin-label">Pegawai <span aria-hidden="true" class="admin-text-danger">*</span></label>
                    <select name="user_id" id="user_id" required
                        class="admin-field p-2.5 @error('user_id') border-red-500 @enderror" @error('user_id') aria-invalid="true" aria-describedby="user_id-error" @enderror>
                        <option value="">Pilih pegawai</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected((int) old('user_id', $selected) === $user->id)>{{ $user->name }}{{ $user->office ? ' — '.$user->office->name : '' }}</option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p id="user_id-error" class="admin-hint admin-text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="message" class="admin-label">Isi Teguran <span aria-hidden="true" class="admin-text-danger">*</span></label>
                    <textarea name="message" id="message" rows="5" maxlength="500" required
                        placeholder="Contoh: Mohon hadir tepat waktu. Sudah tiga kali terlambat pekan ini."
                        class="admin-field p-2.5 @error('message') border-red-500 @enderror" aria-describedby="message-hint @error('message') message-error @enderror" @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                    <p id="message-hint" class="admin-hint">Maksimal 500 karakter.</p>
                    @error('message')
                        <p id="message-error" class="admin-hint admin-text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.reprimands.index') }}" class="admin-button-secondary px-4 py-2 text-sm">Batal</a>
                    <button type="submit" class="admin-button-primary px-6 py-2 text-sm">Kirim Teguran</button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.app>
