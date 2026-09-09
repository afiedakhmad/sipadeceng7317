<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-semibold text-xl text-bps-text leading-tight">
            {{ __('Ajukan Permintaan Desain') }}
        </h2>
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <div class="card">
            <div class="p-6">
                {{--
                    x-data menyimpan pilihan jenis. Radio di bawah memakai
                    x-model="jenis" sehingga blok Platform ikut muncul/hilang,
                    persis seperti versi <select> sebelumnya.
                --}}
                <form method="POST"
                      action="{{ route('permintaan.store') }}"
                      x-data="{ jenis: '{{ old('jenis') }}' }">
                    @csrf

                    {{-- Jenis permintaan sebagai dua kartu pilihan --}}
                    <fieldset>
                        <legend class="block font-medium text-sm text-bps-text mb-2">
                            {{ __('Jenis Permintaan') }}
                        </legend>

                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach (\App\Models\Permintaan::JENIS as $nilai => $label)
                                <label class="choice">
                                    {{-- Radio disembunyikan tapi tetap ada: nama field 'jenis'
                                         dan nilainya tidak berubah untuk backend. --}}
                                    <input type="radio"
                                           name="jenis"
                                           value="{{ $nilai }}"
                                           x-model="jenis"
                                           class="sr-only"
                                           @checked(old('jenis') === $nilai)
                                           required>

                                    <span class="choice-dot" aria-hidden="true"></span>

                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-bps-text">{{ $label }}</span>
                                        <span class="block mt-0.5 text-xs text-bps-muted">
                                            {{ $nilai === 'konten_media_sosial'
                                                ? 'Untuk unggahan Instagram, Facebook, dan sejenisnya.'
                                                : 'Banner, cover publikasi, piagam, dan cetakan lain.' }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <x-input-error :messages="$errors->get('jenis')" class="mt-2" />
                    </fieldset>

                    {{-- Sisa field disusun dua kolom; yang panjang span penuh --}}
                    <div class="mt-6 grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <x-input-label for="judul" :value="__('Judul')" />
                            <x-text-input id="judul" name="judul" type="text" class="block mt-1 w-full"
                                          :value="old('judul')" maxlength="255" required />
                            <x-input-error :messages="$errors->get('judul')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="kategori" :value="__('Kategori')" />
                            <x-text-input id="kategori" name="kategori" type="text" class="block mt-1 w-full"
                                          :value="old('kategori')" placeholder="mis. banner, cover, infografis, piagam" required />
                            <x-input-error :messages="$errors->get('kategori')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="prioritas" :value="__('Prioritas')" />

                            <x-select-input id="prioritas" name="prioritas" class="block mt-1 w-full" required>
                                @foreach (\App\Models\Permintaan::PRIORITAS as $nilai => $label)
                                    <option value="{{ $nilai }}" @selected(old('prioritas', 'sedang') === $nilai)>{{ $label }}</option>
                                @endforeach
                            </x-select-input>

                            <x-input-error :messages="$errors->get('prioritas')" class="mt-2" />
                        </div>

                        {{-- Platform hanya relevan untuk konten media sosial --}}
                        <div x-show="jenis === 'konten_media_sosial'" x-cloak>
                            <x-input-label for="platform" :value="__('Platform')" />
                            <x-text-input id="platform" name="platform" type="text" class="block mt-1 w-full"
                                          :value="old('platform')" placeholder="mis. Instagram, Facebook, X" />
                            <p class="mt-1 text-xs text-bps-muted">Hanya diisi untuk konten media sosial.</p>
                            <x-input-error :messages="$errors->get('platform')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="tone" :value="__('Tone Warna (opsional)')" />

                            <x-select-input id="tone" name="tone" class="block mt-1 w-full">
                                <option value="">-- Tidak ditentukan --</option>
                                @foreach (\App\Models\Permintaan::TONE as $nilai => $label)
                                    <option value="{{ $nilai }}" @selected(old('tone') === $nilai)>{{ $label }}</option>
                                @endforeach
                            </x-select-input>

                            <x-input-error :messages="$errors->get('tone')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="tanggal_dibutuhkan" :value="__('Tanggal Dibutuhkan')" />
                            <x-text-input id="tanggal_dibutuhkan" name="tanggal_dibutuhkan" type="date"
                                          class="block mt-1 w-full" :value="old('tanggal_dibutuhkan')"
                                          min="{{ now()->toDateString() }}" required />
                            <x-input-error :messages="$errors->get('tanggal_dibutuhkan')" class="mt-2" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="deskripsi" :value="__('Deskripsi')" />
                            <x-textarea-input id="deskripsi" name="deskripsi" rows="5" class="block mt-1 w-full"
                                              placeholder="Jelaskan kebutuhan desain: isi teks, data yang ditampilkan, referensi, dan hal lain yang perlu diperhatikan."
                                              required>{{ old('deskripsi') }}</x-textarea-input>
                            <x-input-error :messages="$errors->get('deskripsi')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-3 mt-8 pt-5 border-t border-bps-border">
                        <a href="{{ route('permintaan.index') }}" class="btn btn-ghost">
                            {{ __('Batal') }}
                        </a>

                        <button type="submit" class="btn btn-primary">
                            {{ __('Kirim Permintaan') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
