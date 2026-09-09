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
                                        <span class="font-medium">{{ $item->name }}</span>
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
                                        </form>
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
