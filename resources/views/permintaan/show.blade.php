<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
                {{ __('Detail Permintaan') }}
            </h2>

            <a href="{{ route('permintaan.index') }}"
               class="text-sm text-bps-blue hover:text-bps-blue-dark underline">
                {{ __('Kembali ke daftar') }}
            </a>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto">
        @if ($errors->any())
            <div class="kotak-galat mb-4">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Detail permintaan -->
        <div class="card overflow-hidden">
            <div class="p-6">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="font-heading text-lg font-semibold text-bps-text">{{ $permintaan->judul }}</h3>

                    <x-badge-status :status="$permintaan->status" />
                    <x-badge-prioritas :prioritas="$permintaan->prioritas" />
                </div>

                <dl class="mt-6 grid gap-x-6 gap-y-4 sm:grid-cols-2">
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
                        <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Editor</dt>
                        <dd class="mt-1 text-sm text-bps-text">{{ $permintaan->editor?->name ?? 'Belum ditugaskan' }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Tanggal Permintaan</dt>
                        <dd class="mt-1 text-sm text-bps-text">{{ $permintaan->tanggal_permintaan->format('d M Y') }}</dd>
                    </div>

                    <div>
                        <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Tanggal Dibutuhkan</dt>
                        <dd class="mt-1 text-sm text-bps-text">{{ $permintaan->tanggal_dibutuhkan->format('d M Y') }}</dd>
                    </div>

                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold text-bps-muted uppercase tracking-wider">Deskripsi</dt>
                        <dd class="mt-1 text-sm text-bps-text whitespace-pre-line">{{ $permintaan->deskripsi }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Hasil desain -->
        <div class="mt-6 card overflow-hidden">
            <div class="p-6">
                <h3 class="font-heading font-semibold text-bps-text">Hasil Desain</h3>

                @if ($hasilDesain->isEmpty())
                    <p class="mt-2 text-sm text-bps-muted">Editor belum mengunggah hasil desain.</p>
                @else
                    <ul class="mt-4 divide-y divide-bps-border">
                        @foreach ($hasilDesain as $hasil)
                            <li class="py-3 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="text-sm font-medium text-bps-text">Versi {{ $hasil->versi }}</span>
                                    <span class="ms-2 text-xs text-bps-muted">
                                        {{ $hasil->tanggal_unggah->format('d M Y H:i') }}
                                    </span>
                                </div>

                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($hasil->berkas) }}"
                                   target="_blank" rel="noopener"
                                   class="text-sm text-bps-blue hover:text-bps-blue-dark underline">
                                    Lihat / unduh berkas
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <!-- Catatan revisi -->
        <div class="mt-6 card overflow-hidden">
            <div class="p-6">
                <h3 class="font-heading font-semibold text-bps-text">Catatan Revisi</h3>

                @if ($revisi->isEmpty())
                    <p class="mt-2 text-sm text-bps-muted">Belum ada catatan revisi.</p>
                @else
                    <ul class="mt-4 space-y-3">
                        @foreach ($revisi as $catatan)
                            <li class="rounded-md border border-bps-border bg-bps-bg/60 p-3">
                                <div class="text-xs text-bps-muted">
                                    {{ $catatan->created_at->format('d M Y H:i') }}
                                </div>
                                <p class="mt-1 text-sm text-bps-text whitespace-pre-line">{{ $catatan->catatan }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <!-- Aksi persetujuan -->
        @if ($permintaan->status === 'menunggu_persetujuan')
            <div class="mt-6 card overflow-hidden">
                <div class="p-6">
                    <h3 class="font-heading font-semibold text-bps-text">Tinjau Hasil Desain</h3>

                    <p class="mt-1 text-sm text-bps-muted">
                        Setujui bila hasil sudah sesuai, atau kirim catatan revisi agar editor memperbaikinya.
                    </p>

                    <form method="POST" action="{{ route('permintaan.setujui', $permintaan) }}" class="mt-4">
                        @csrf
                        @method('PATCH')

                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-bps-green border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:brightness-95 focus:outline-none focus:ring-2 focus:ring-bps-green focus:ring-offset-2 transition ease-in-out duration-150">
                            {{ __('Setujui') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('permintaan.revisi', $permintaan) }}"
                          class="mt-6 pt-6 border-t border-bps-border">
                        @csrf

                        <x-input-label for="catatan" :value="__('Minta Revisi')" />

                        <x-textarea-input id="catatan" name="catatan" rows="4" class="block mt-1 w-full"
                                          placeholder="Jelaskan bagian yang perlu diperbaiki."
                                          required>{{ old('catatan') }}</x-textarea-input>

                        <x-input-error :messages="$errors->get('catatan')" class="mt-2" />

                        <div class="flex items-center justify-end mt-4">
                            <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-bps-orange border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:brightness-95 focus:outline-none focus:ring-2 focus:ring-bps-orange focus:ring-offset-2 transition ease-in-out duration-150">
                                {{ __('Kirim Catatan Revisi') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
