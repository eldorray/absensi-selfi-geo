<x-layouts.mobile title="Tulis Teguran" backUrl="{{ route('attendance.reprimands.index') }}" :isSheet="true">
    <form action="{{ route('attendance.reprimands.store') }}" method="POST" class="g-card"
        x-data="{ sending: false }" @submit="sending = true" @pageshow.window="sending = false">
        @csrf

        @if ($users->isEmpty())
            <x-guru.notice tone="warn" role="status">Belum ada guru di unit Anda yang bisa ditegur.</x-guru.notice>
        @endif

        <x-guru.field label="Guru" for="user_id" error="user_id" :required="true">
            <select name="user_id" id="user_id" class="g-input" required
                @error('user_id') aria-invalid="true" aria-describedby="user_id-error" @enderror>
                <option value="">Pilih guru</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((int) old('user_id', $selected) === $user->id)>{{ $user->name }}</option>
                @endforeach
            </select>
        </x-guru.field>

        <x-guru.field label="Isi teguran" for="message" error="message" :required="true"
            hint="Maksimal 500 karakter. Guru melihatnya saat membuka beranda atau halaman absen.">
            <textarea name="message" id="message" rows="5" maxlength="500" class="g-input" required
                placeholder="Contoh: Mohon hadir tepat waktu."
                aria-describedby="message-hint @error('message') message-error @enderror" @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
        </x-guru.field>

        <button type="submit" class="g-btn g-btn--primary g-btn--block" :disabled="sending" :aria-busy="sending.toString()">
            <x-guru.icon name="send" />
            <span x-text="sending ? 'Mengirim…' : 'Kirim Teguran'">Kirim Teguran</span>
        </button>
    </form>
</x-layouts.mobile>
