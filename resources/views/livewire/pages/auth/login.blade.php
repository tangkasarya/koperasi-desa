<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-6">
        <h2 class="text-xl font-semibold tracking-tight text-stone-900">Masuk ke Sistem</h2>
        <p class="mt-1 text-sm text-stone-500">Gunakan email dan kata sandi akun koperasi Anda.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login" class="space-y-4">
        <div>
            <x-input-label for="email" value="Alamat Email" />
            <x-text-input
                wire:model="form.email"
                id="email"
                class="block mt-1.5 w-full"
                type="email"
                name="email"
                placeholder="nama@koperasi.test"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('form.email')" class="mt-1.5" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata Sandi" />
                @if (Route::has('password.request'))
                    <a
                        class="text-xs font-medium text-emerald-800 hover:text-emerald-950 underline underline-offset-2"
                        href="{{ route('password.request') }}"
                        wire:navigate
                    >
                        Lupa kata sandi?
                    </a>
                @endif
            </div>

            <x-text-input
                wire:model="form.password"
                id="password"
                class="block mt-1.5 w-full"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            />

            <x-input-error :messages="$errors->get('form.password')" class="mt-1.5" />
        </div>

        <div class="pt-1">
            <label for="remember" class="inline-flex items-center cursor-pointer">
                <input
                    wire:model="form.remember"
                    id="remember"
                    type="checkbox"
                    class="rounded border-stone-300 text-emerald-900 focus:ring-emerald-800/30"
                    name="remember"
                >
                <span class="ms-2 text-sm text-stone-600">Ingat sesi saya</span>
            </label>
        </div>

        <div class="pt-2">
            <x-primary-button class="w-full">
                Masuk
            </x-primary-button>
        </div>
    </form>
</div>
