<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
            {{ __('Kelola Permintaan') }}
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto">
        <x-hasil-cari :cari="$cari" :jumlah="$jumlahTampil" :reset="route('admin.kelola.index')" />

        @if ($errors->any())
            <div class="kotak-galat mb-4">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Filter bar --}}
        <form method="GET" action="{{ route('admin.kelola.index') }}" class="fbar">
            {{-- Jaga kata kunci pencarian saat filter di-submit --}}
            <input type="hidden" name="cari" value="{{ $cari }}">

            <div class="fbar-item">
                <x-input-label for="f-status" :value="__('Status')" />
                <x-select-input id="f-status" name="status" class="block mt-1 w-full">
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\Permintaan::STATUS as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($status === $nilai)>{{ $label }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <div class="fbar-item">
                <x-input-label for="f-prioritas" :value="__('Prioritas')" />
                <x-select-input id="f-prioritas" name="prioritas" class="block mt-1 w-full">
                    <option value="">Semua Prioritas</option>
                    @foreach (\App\Models\Permintaan::PRIORITAS as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($prioritas === $nilai)>{{ $label }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <div class="fbar-item">
                <x-input-label for="f-jenis" :value="__('Jenis')" />
                <x-select-input id="f-jenis" name="jenis" class="block mt-1 w-full">
                    <option value="">Semua Jenis</option>
                    @foreach (\App\Models\Permintaan::JENIS as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($jenis === $nilai)>{{ $label }}</option>
                    @endforeach
                </x-select-input>
            </div>

            <button type="submit" class="btn btn-biru btn-sm">{{ __('Saring') }}</button>

            @if ($status || $prioritas || $jenis)
                <a href="{{ route('admin.kelola.index') }}" class="btn btn-ghost btn-sm">{{ __('Reset') }}</a>
            @endif

            <span class="fbar-info">
                Menampilkan {{ $jumlahTampil }} dari {{ $totalSemua }} permintaan
            </span>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th>Pemohon</th>
                            <th>Jenis</th>
                            <th>Prioritas</th>
                            <th>Status</th>
                            <th>Editor</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($permintaan as $item)
                            @php
                                // Permintaan yang masih "diajukan" adalah yang menunggu
                                // verifikasi admin sekaligus penugasan editor.
                                $perluVerifikasi = $item->status === 'diajukan';
                                $idForm = 'form-'.$item->id;
                            @endphp

                            <tr>
                                <td class="font-medium text-bps-muted whitespace-nowrap">{{ $item->kode_tiket }}</td>

                                <td>
                                    <span class="font-medium">{{ $item->judul }}</span>
                                </td>

                                <td>
                                    {{ $item->pemohon?->name ?? '—' }}
                                    <div class="sub">{{ $item->pemohon?->tim ?? 'Tanpa tim' }}</div>
                                </td>

                                <td>
                                    {{ $item->labelJenis() }}
                                    <div class="sub">{{ $item->kategori }}</div>
                                </td>

                                <td><x-badge-prioritas :prioritas="$item->prioritas" /></td>
                                <td><x-badge-status :status="$item->status" /></td>

                                <td>
                                    @if ($perluVerifikasi)
                                        {{-- Atribut form="..." menautkan select ini ke <form>
                                             di kolom Aksi. Dipakai karena satu <form> tidak boleh
                                             membentang melintasi beberapa <td>. --}}
                                        <label class="sr-only" for="id_editor_{{ $item->id }}">Editor</label>
                                        <x-select-input id="id_editor_{{ $item->id }}"
                                                        name="id_editor"
                                                        form="{{ $idForm }}"
                                                        class="text-sm">
                                            {{-- Placeholder bernilai kosong dan berada di urutan
                                                 pertama, jadi inilah yang terpilih otomatis saat
                                                 id_editor masih null — bukan nama editor pertama. --}}
                                            <option value="">&mdash; Tugaskan editor &mdash;</option>
                                            @foreach ($daftarEditor as $editor)
                                                <option value="{{ $editor->id }}" @selected($item->id_editor === $editor->id)>
                                                    {{ $editor->name }}
                                                </option>
                                            @endforeach
                                        </x-select-input>
                                    @else
                                        {{ $item->editor?->name ?? 'Belum ditugaskan' }}
                                    @endif
                                </td>

                                <td>
                                    <form id="{{ $idForm }}"
                                          method="POST"
                                          action="{{ route('admin.kelola.update', $item) }}"
                                          class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PUT')

                                        @if ($perluVerifikasi)
                                            {{-- Verifikasi = simpan editor pilihan + naikkan status
                                                 ke 'diverifikasi' dalam satu klik. --}}
                                            <input type="hidden" name="status" value="diverifikasi">

                                            <button type="submit" class="btn btn-primary btn-sm">
                                                {{ __('Verifikasi') }}
                                            </button>
                                        @else
                                            {{-- PENTING: id_editor ikut dikirim sebagai hidden.
                                                 Controller memakai $validated['id_editor'] ?? null,
                                                 jadi kalau field ini tidak ada, penugasan editor
                                                 yang sudah tersimpan akan terhapus jadi NULL. --}}
                                            <input type="hidden" name="id_editor" value="{{ $item->id_editor }}">

                                            <label class="sr-only" for="status_{{ $item->id }}">Status</label>
                                            <x-select-input id="status_{{ $item->id }}" name="status" class="text-sm">
                                                @foreach (\App\Models\Permintaan::STATUS as $nilai => $label)
                                                    <option value="{{ $nilai }}" @selected($item->status === $nilai)>{{ $label }}</option>
                                                @endforeach
                                            </x-select-input>

                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                {{ __('Simpan') }}
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-bps-muted py-10">
                                    @if ($status || $prioritas || $jenis)
                                        Tidak ada permintaan yang cocok dengan filter ini.
                                    @else
                                        Belum ada permintaan yang masuk.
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
