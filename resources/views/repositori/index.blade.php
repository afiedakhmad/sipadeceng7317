<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
            {{ __('Repositori Aset') }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Form unggah aset --}}
        <div class="form-card">
            <h3 class="font-heading font-semibold text-bps-text">Unggah Aset Baru</h3>

            <p class="mt-1 text-sm text-bps-muted">
                Format JPG, JPEG, PNG, atau PDF. Ukuran maksimal 5 MB.
                Periode aset dicatat otomatis dari tanggal unggah.
            </p>

            <form method="POST" action="{{ route('repositori.store') }}"
                  enctype="multipart/form-data" class="mt-5">
                @csrf

                <div class="field-grid">
                    <div>
                        <x-input-label for="nama" :value="__('Nama Aset')" />
                        <x-text-input id="nama" name="nama" type="text" class="block mt-1 w-full"
                                      :value="old('nama')" placeholder="mis. Logo BPS Luwu 2026" required />
                        <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="kategori" :value="__('Kategori')" />
                        <x-text-input id="kategori" name="kategori" type="text" class="block mt-1 w-full"
                                      :value="old('kategori')" placeholder="mis. logo, template, foto" required />
                        <x-input-error :messages="$errors->get('kategori')" class="mt-2" />
                    </div>

                    <div class="field-full">
                        <x-input-label for="berkas" :value="__('Berkas')" />

                        <input id="berkas" name="berkas" type="file" required
                               accept=".jpg,.jpeg,.png,.pdf"
                               class="block mt-1 w-full text-sm text-bps-text file:me-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-bps-blue file:text-white hover:file:bg-bps-blue-dark" />

                        <x-input-error :messages="$errors->get('berkas')" class="mt-2" />
                    </div>
                </div>

                <div class="flex items-center justify-end mt-6 pt-5 border-t border-bps-border">
                    <button type="submit" class="btn btn-primary">{{ __('Unggah Aset') }}</button>
                </div>
            </form>
        </div>

        {{-- Filter bar --}}
        <form method="GET" action="{{ route('repositori.index') }}" class="fbar !mb-0">
            <div class="fbar-item">
                <x-input-label for="f-kategori" :value="__('Kategori')" />
                <x-select-input id="f-kategori" name="kategori" class="block mt-1 w-full">
                    <option value="">Semua Kategori</option>
                    @foreach ($daftarKategori as $pilihan)
                        <option value="{{ $pilihan }}" @selected($kategori === $pilihan)>{{ $pilihan }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <div class="fbar-item">
                <x-input-label for="f-tahun" :value="__('Tahun')" />
                <x-select-input id="f-tahun" name="tahun" class="block mt-1 w-full">
                    <option value="">Semua Tahun</option>
                    @foreach ($daftarTahun as $pilihan)
                        <option value="{{ $pilihan }}" @selected($tahun === $pilihan)>{{ $pilihan }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <button type="submit" class="btn btn-biru btn-sm">{{ __('Saring') }}</button>

            @if ($kategori || $tahun)
                <a href="{{ route('repositori.index') }}" class="btn btn-ghost btn-sm">{{ __('Reset') }}</a>
            @endif

            <span class="fbar-info">{{ $jumlahTampil }} aset tersimpan</span>
        </form>

        {{-- Daftar aset --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Nama Aset</th>
                            <th>Kategori</th>
                            <th>Periode</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($aset as $item)
                            <tr>
                                <td>
                                    <span class="font-medium">{{ $item->nama }}</span>
                                    @if ($item->permintaan)
                                        <div class="sub">Dari: {{ $item->permintaan->judul }}</div>
                                    @endif
                                </td>

                                <td>{{ $item->kategori }}</td>

                                <td class="whitespace-nowrap">{{ $item->periode() }}</td>

                                <td>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ $item->urlBerkas() }}" target="_blank" rel="noopener"
                                           class="btn btn-ghost btn-sm">
                                            {{ __('Unduh') }}
                                        </a>

                                        <form method="POST" action="{{ route('repositori.destroy', $item) }}">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-hapus btn-sm"
                                                    onclick="return confirm('Hapus aset ini beserta berkasnya?')">
                                                {{ __('Hapus') }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-bps-muted py-10">
                                    @if ($kategori || $tahun)
                                        Tidak ada aset yang cocok dengan filter ini.
                                    @else
                                        Belum ada aset di repositori.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
