<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $email = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah digunakan akun lain.',
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
        $this->dispatch('toast', type: 'success', message: 'Informasi profil berhasil diperbarui.');
    }

    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section>
    <div class="px-6 py-4 border-b border-stone-200 bg-stone-50/50">
        <h3 class="text-sm font-semibold text-stone-900">Informasi Profil</h3>
        <p class="text-xs text-stone-500 mt-0.5">
            Perbarui nama lengkap dan alamat email yang digunakan untuk masuk ke sistem.
        </p>
    </div>

    <form wire:submit="updateProfileInformation">
        <div class="p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="name" value="Nama Lengkap *" />
                    <x-text-input wire:model="name" id="name" name="name" type="text" class="mt-1 block w-full" required autofocus autocomplete="name" />
                    <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-input-label for="email" value="Alamat Email *" />
                    <x-text-input wire:model="email" id="email" name="email" type="email" class="mt-1 block w-full" required autocomplete="username" />
                    <x-input-error class="mt-1.5" :messages="$errors->get('email')" />
                </div>
            </div>

            @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
                <div class="rounded-md border border-amber-200 bg-amber-50/60 p-3 text-xs text-amber-900">
                    Alamat email Anda belum diverifikasi.
                    <button wire:click.prevent="sendVerification" class="underline font-semibold ml-1 hover:text-amber-950">
                        Kirim ulang tautan verifikasi.
                    </button>
                </div>
            @endif
        </div>

        <div class="px-6 py-3.5 bg-stone-50/70 border-t border-stone-200 flex items-center justify-end">
            <x-primary-button wire:loading.attr="disabled">Simpan Perubahan</x-primary-button>
        </div>
    </form>
</section>
