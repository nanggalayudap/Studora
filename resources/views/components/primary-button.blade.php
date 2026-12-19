<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex h-9 items-center justify-center rounded-md bg-accent px-3.5 text-sm font-medium text-white dark:text-[#111315] transition-colors hover:bg-accent-hover focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-canvas disabled:opacity-50']) }}>
    {{ $slot }}
</button>
