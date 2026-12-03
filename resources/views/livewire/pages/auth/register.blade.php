<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#0F2942]">
            Create your account
        </h1>
        <p class="mt-1 text-sm text-[#475569]">
            Set up your Freightline Carriers portal for time-critical UK road, European logistics, and air freight dispatch.
        </p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input
                wire:model="name"
                id="name"
                class="block mt-1.5 w-full"
                type="text"
                name="name"
                placeholder="Alex Taylor"
                required
                autofocus
                autocomplete="name"
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input
                wire:model="email"
                id="email"
                class="block mt-1.5 w-full"
                type="email"
                name="email"
                placeholder="alex@mybusiness.co.uk"
                required
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div x-data="{ show: false }">
            <x-input-label for="password" :value="__('Password')" />
            <div class="relative mt-1.5">
                <x-text-input
                    wire:model="password"
                    id="password"
                    class="block w-full pr-14"
                    x-bind:type="show ? 'text' : 'password'"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                />
                <button
                    type="button"
                    @click="show = !show"
                    class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-[#475569] hover:text-[#0F2942]"
                    aria-label="Toggle password visibility"
                >
                    <span x-text="show ? 'Hide' : 'Show'">Show</span>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input
                wire:model="password_confirmation"
                id="password_confirmation"
                class="block mt-1.5 w-full"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="pt-1">
            <x-primary-button class="w-full">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>

    <p class="mt-6 border-t border-gray-200 pt-5 text-center text-sm text-[#475569]">
        {{ __('Already registered?') }}
        <a class="font-semibold text-[#0F2942] hover:text-[#E85D3F] transition" href="{{ route('login') }}" wire:navigate>
            Sign in
        </a>
    </p>
</div>
