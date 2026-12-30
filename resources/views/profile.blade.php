<x-app-layout>
    <x-slot name="header">
        <h1 class="text-sm sm:text-base font-semibold tracking-tight text-stone-900">
            Profil Akun
        </h1>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <div class="p-6 bg-white border border-stone-200 rounded-lg">
            <livewire:profile.update-profile-information-form />
        </div>

        <div class="p-6 bg-white border border-stone-200 rounded-lg">
            <livewire:profile.update-password-form />
        </div>
    </div>
</x-app-layout>
