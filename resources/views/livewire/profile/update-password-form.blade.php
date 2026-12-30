<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ], [
                'current_password.required' => 'Kata sandi saat ini wajib diisi.',
                'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.min' => 'Kata sandi baru minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
        $this->dispatch('toast', type: 'success', message: 'Kata sandi akun Anda berhasil diperbarui.');
    }
}; ?>

<section>
    <div class="px-6 py-4 border-b border-stone-200 bg-stone-50/50">
        <h3 class="text-sm font-semibold text-stone-900">Ubah Kata Sandi</h3>
        <p class="text-xs text-stone-500 mt-0.5">
            Gunakan kata sandi yang kuat (minimal 8 karakter) untuk menjaga keamanan transaksi akun Anda.
        </p>
    </div>

    <form wire:submit="updatePassword">
        <div class="p-6 space-y-4">
            <div>
                <x-input-label for="update_password_current_password" value="Kata Sandi Saat Ini *" />
                <x-text-input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full max-w-md" autocomplete="current-password" />
                <x-input-error :messages="$errors->get('current_password')" class="mt-1.5" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="update_password_password" value="Kata Sandi Baru *" />
                    <x-text-input wire:model="password" id="update_password_password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
                </div>

                <div>
                    <x-input-label for="update_password_password_confirmation" value="Konfirmasi Kata Sandi Baru *" />
                    <x-text-input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                    <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
                </div>
            </div>
        </div>

        <div class="px-6 py-3.5 bg-stone-50/70 border-t border-stone-200 flex items-center justify-end">
            <x-primary-button wire:loading.attr="disabled">Perbarui Kata Sandi</x-primary-button>
        </div>
    </form>
</section>
