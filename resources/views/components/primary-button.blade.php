<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-bps-blue border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-bps-blue-dark focus:bg-bps-blue-dark active:bg-bps-blue-dark focus:outline-none focus:ring-2 focus:ring-bps-blue focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
