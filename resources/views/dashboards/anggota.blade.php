<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Anggota Koperasi
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
                <div class="p-6 text-gray-900">
                    <p class="font-medium">Selamat datang, {{ auth()->user()->name }}.</p>
                    <p class="mt-1 text-sm text-gray-600">
                        Anda login sebagai <span class="font-semibold uppercase">Anggota</span>. Modul dashboard lengkap akan dibangun pada Tahap 4A.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
