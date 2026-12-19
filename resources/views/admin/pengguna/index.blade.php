<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
            {{ __('Manajemen Pengguna') }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto">
        @if ($errors->any())
            <div class="kotak-galat mb-4">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="fbar">
            <span class="text-sm text-bps-muted">
                {{ $pengguna->count() }} pengguna terdaftar &middot; {{ $jumlahAdmin }} admin
            </span>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Tim</th>
                            <th>Peran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($pengguna as $item)
                            @php
                                $akunSendiri = $item->id === auth()->id();

                                // Avatar inisial: huruf pertama dari maksimal dua kata nama.
                                $inisial = collect(explode(' ', $item->name))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
                                    ->implode('');
                            @endphp

                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="wl-avatar">{{ $inisial }}</span>
                                        <div class="min-w-0">
                                            <div class="font-medium">{{ $item->name }}</div>
                                            @if ($item->username)
                                                <div class="text-xs text-bps-muted">{{ $item->username }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="text-bps-muted">{{ $item->email }}</td>

                                <td>{{ $item->tim ?: '—' }}</td>

                                <td><x-badge-peran :peran="$item->peran" /></td>

                                <td>
                                    @if ($akunSendiri)
                                        {{-- Peran sendiri sengaja tidak bisa diubah dari sini,
                                             sejalan dengan penjagaan di controller. --}}
                                        <span class="text-sm text-bps-muted italic">Akun Anda</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.pengguna.update', $item) }}"
                                              class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @method('PATCH')

                                            <label class="sr-only" for="peran_{{ $item->id }}">Peran</label>
                                            <x-select-input id="peran_{{ $item->id }}" name="peran" class="text-sm">
                                                @foreach (\App\Models\User::PERAN as $nilai => $label)
                                                    <option value="{{ $nilai }}" @selected($item->peran === $nilai)>{{ $label }}</option>
                                                @endforeach
                                            </x-select-input>

                                            <label class="sr-only" for="tim_{{ $item->id }}">Tim</label>
                                            <x-text-input id="tim_{{ $item->id }}" name="tim" type="text"
                                                          class="text-sm w-36" :value="$item->tim"
                                                          placeholder="Tim (opsional)" />

                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                {{ __('Simpan') }}
                                            </button>

                                            <button type="button" class="btn btn-ghost btn-sm"
                                                    x-data
                                                    x-on:click.prevent="$dispatch('open-modal', 'ganti-password-{{ $item->id }}')">
                                                {{ __('Ganti Password') }}
                                            </button>
                                        </form>

                                        <x-modal name="ganti-password-{{ $item->id }}"
                                                 :show="$errors->gantiPassword->isNotEmpty() && (int) old('id_pengguna') === $item->id"
                                                 focusable>
                                            <form method="POST" action="{{ route('admin.pengguna.password', $item) }}" class="p-6 space-y-4">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="id_pengguna" value="{{ $item->id }}">

                                                <div>
                                                    <h3 class="font-heading text-lg font-semibold text-bps-text">
                                                        Ganti Password: {{ $item->name }}
                                                    </h3>
                                                    <p class="mt-1 text-sm text-bps-muted">
                                                        Minimal 8 karakter. Setelah disimpan, {{ $item->name }} akan keluar dari semua perangkat dan harus masuk dengan password baru.
                                                    </p>
                                                </div>

                                                <div>
                                                    <x-input-label for="password_{{ $item->id }}" :value="__('Password Baru')" />
                                                    <x-text-input id="password_{{ $item->id }}" name="password" type="password"
                                                                  class="mt-1 block w-full" autocomplete="new-password" required />
                                                </div>

                                                <div>
                                                    <x-input-label for="password_confirmation_{{ $item->id }}" :value="__('Ulangi Password Baru')" />
                                                    <x-text-input id="password_confirmation_{{ $item->id }}" name="password_confirmation" type="password"
                                                                  class="mt-1 block w-full" autocomplete="new-password" required />
                                                </div>

                                                <x-input-error :messages="$errors->gantiPassword->get('password')" />

                                                <div class="flex justify-end gap-2">
                                                    <button type="button" class="btn btn-ghost btn-sm" x-on:click="$dispatch('close')">
                                                        {{ __('Batal') }}
                                                    </button>
                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                        {{ __('Simpan Password') }}
                                                    </button>
                                                </div>
                                            </form>
                                        </x-modal>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
