<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
                {{ __('Detail Tugas') }}
            </h2>

            <a href="{{ route('editor.tugas.index') }}" class="btn btn-ghost btn-sm">
                {{ __('Kembali ke Daftar') }}
            </a>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        {{-- Info permintaan — read-only, bukan form --}}
        <div class="form-card">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge-status :status="$permintaan->status" />
                <x-badge-prioritas :prioritas="$permintaan->prioritas" />
                <span class="text-xs text-bps-muted">{{ $permintaan->kode_tiket }}</span>
            </div>

            <h3 class="mt-3 font-heading text-lg font-semibold text-bps-text">
                {{ $permintaan->judul }}
            </h3>

            <dl class="mt-5 field-grid">
                <div>
                    <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Pemohon</dt>
                    <dd class="mt-1 text-sm text-bps-text">
                        {{ $permintaan->pemohon?->name ?? '—' }}
                        @if ($permintaan->pemohon?->tim)
                            <span class="text-bps-muted">({{ $permintaan->pemohon->tim }})</span>
                        @endif
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Jenis</dt>
                    <dd class="mt-1 text-sm text-bps-text">{{ $permintaan->labelJenis() }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Kategori</dt>
                    <dd class="mt-1 text-sm text-bps-text">{{ $permintaan->kategori }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Platform</dt>
                    <dd class="mt-1 text-sm text-bps-text">{{ $permintaan->platform ?? '—' }}</dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Tone Warna</dt>
                    <dd class="mt-1 text-sm text-bps-text">
                        {{ $permintaan->tone ? \App\Models\Permintaan::TONE[$permintaan->tone] : '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Tenggat</dt>
                    <dd class="mt-1 text-sm text-bps-text">
                        {{ $permintaan->tanggal_dibutuhkan->locale('id')->translatedFormat('d M Y') }}
                    </dd>
                </div>

                <div class="field-full">
                    <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Deskripsi</dt>
                    <dd class="mt-1 text-sm text-bps-text whitespace-pre-line">{{ $permintaan->deskripsi }}</dd>
                </div>
            </dl>
        </div>

        {{-- Catatan revisi dari pemohon --}}
        @if ($revisi->isNotEmpty())
            <div class="form-card">
                <h3 class="font-heading font-semibold text-bps-text">Catatan Revisi dari Pemohon</h3>

                <p class="mt-1 text-sm text-bps-muted">
                    Perbaiki hal-hal berikut sebelum mengunggah versi baru.
                </p>

                <ul class="note-list mt-4">
                    @foreach ($revisi as $catatan)
                        <li class="note">
                            <div class="note-tanggal">
                                {{ $catatan->created_at->locale('id')->translatedFormat('d M Y H:i') }}
                            </div>
                            <p class="note-isi">{{ $catatan->catatan }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Riwayat hasil desain --}}
        <div class="form-card">
            <h3 class="font-heading font-semibold text-bps-text">Hasil Desain Terunggah</h3>

            @if ($hasilDesain->isEmpty())
                <p class="mt-2 text-sm text-bps-muted">Belum ada hasil desain yang diunggah.</p>
            @else
                <ul class="mt-4 divide-y divide-bps-border">
                    @foreach ($hasilDesain as $hasil)
                        <li class="py-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-sm font-medium text-bps-text">Versi {{ $hasil->versi }}</span>
                                <span class="ms-2 text-xs text-bps-muted">
                                    {{ $hasil->tanggal_unggah->locale('id')->translatedFormat('d M Y H:i') }}
                                </span>
                            </div>

                            <a href="{{ $hasil->urlBerkas() }}" target="_blank" rel="noopener"
                               class="text-sm text-bps-blue hover:text-bps-blue-dark underline">
                                Lihat / unduh berkas
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Form unggah hasil --}}
        <div class="form-card">
            <h3 class="font-heading font-semibold text-bps-text">Unggah Hasil Desain</h3>

            <p class="mt-1 text-sm text-bps-muted">
                Format JPG, JPEG, PNG, atau PDF. Ukuran maksimal 5 MB.
                Setiap unggahan tersimpan sebagai versi baru dan status permintaan
                berubah menjadi "Menunggu Persetujuan".
            </p>

            <form method="POST" action="{{ route('editor.tugas.upload', $permintaan) }}"
                  enctype="multipart/form-data" class="mt-5">
                @csrf

                <div class="field-grid">
                    <div class="field-full">
                        <x-input-label for="berkas" :value="__('Berkas Desain')" />

                        <input id="berkas" name="berkas" type="file" required
                               accept=".jpg,.jpeg,.png,.pdf"
                               class="block mt-1 w-full text-sm text-bps-text file:me-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-bps-blue file:text-white hover:file:bg-bps-blue-dark" />

                        <x-input-error :messages="$errors->get('berkas')" class="mt-2" />
                    </div>

                    <div class="field-full">
                        <x-input-label :value="__('Versi')" />

                        {{-- Sekadar info: nomor versi dihitung otomatis di backend
                             saat berkas disimpan, bukan diisi manual di sini. --}}
                        <div class="info-row mt-1">
                            Akan tersimpan sebagai <strong>Versi {{ $versiBerikutnya }}</strong>
                            <span class="text-bps-muted">— dihitung otomatis, tidak perlu diisi.</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 mt-6 pt-5 border-t border-bps-border">
                    <a href="{{ route('editor.tugas.index') }}" class="btn btn-ghost">
                        {{ __('Batal') }}
                    </a>

                    <button type="submit" class="btn btn-primary">
                        {{ __('Unggah Hasil') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
