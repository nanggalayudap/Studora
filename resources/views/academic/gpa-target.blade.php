<x-app-layout title="Target & Simulasi IPK">
    <x-slot name="header">
        <x-ui.page-header
            title="Target &amp; Simulasi IPK"
            subtitle="Tetapkan target IPK pribadi dan simulasikan kombinasi nilai semester mendatang tanpa mengubah data akademik nyata."
        />
    </x-slot>

    @if (session('status'))
        <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
    @endif

    @if ($errors->any())
        <x-ui.alert type="danger">
            <ul class="list-disc space-y-1 ps-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.card>
        <form method="POST" action="{{ route('academic.gpa-target.save') }}" class="flex flex-col gap-4 sm:flex-row sm:items-end">
            @csrf
            <div class="max-w-xs flex-1">
                <x-input-label for="target_gpa" value="Target IPK Tersimpan (0.00 – 4.00)" />
                <x-text-input id="target_gpa" name="target_gpa" type="number" step="0.01" min="0" max="4" class="mt-1 block w-full tabular-nums" :value="old('target_gpa', number_format($savedTargetGpa, 2, '.', ''))" required />
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">
                Simpan Target IPK
            </button>
        </form>
    </x-ui.card>

    <livewire:academic.gpa-simulator />
</x-app-layout>
