<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Peran -->
        <div class="mt-4">
            <x-input-label for="peran" :value="__('Peran')" />

            <x-select-input id="peran" name="peran" class="block mt-1 w-full" required>
                @foreach (\App\Models\User::PERAN as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('peran', 'pemohon') === $nilai)>{{ $label }}</option>
                @endforeach
            </x-select-input>

            <x-input-error :messages="$errors->get('peran')" class="mt-2" />
        </div>

        <!-- Tim -->
        <div class="mt-4">
            <x-input-label for="tim" :value="__('Tim (opsional)')" />
            <x-text-input id="tim" class="block mt-1 w-full" type="text" name="tim" :value="old('tim')" autocomplete="organization" />
            <x-input-error :messages="$errors->get('tim')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-bps-muted hover:text-bps-text rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
