<?php

declare(strict_types=1);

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
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#0F2942]">
            Welcome back
        </h1>
        <p class="mt-1 text-sm text-[#475569]">
            Sign in to your Freightline Carriers account to book urgent UK &amp; European consignments, download labels, and monitor live tracking.
        </p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login" class="space-y-4">
        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input
                wire:model="form.email"
                id="email"
                class="block mt-1.5 w-full"
                type="email"
                name="email"
                placeholder="alex@mybusiness.co.uk"
                required
                autofocus
                autocomplete="username"
            />
            <x-input-error :messages="$errors->get('form.email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div x-data="{ show: false }">
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-[#E85D3F] hover:text-[#D1482B] transition focus:outline-none" href="{{ route('password.request') }}" wire:navigate>
                        {{ __('Forgot password?') }}
                    </a>
                @endif
            </div>

            <div class="relative mt-1.5">
                <x-text-input
                    wire:model="form.password"
                    id="password"
                    class="block w-full pr-14"
                    x-bind:type="show ? 'text' : 'password'"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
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

            <x-input-error :messages="$errors->get('form.password')" class="mt-1.5" />
        </div>

        <!-- Remember Me -->
        <div>
            <label for="remember" class="inline-flex items-center cursor-pointer">
                <input wire:model="form.remember" id="remember" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-[#0F2942] focus:ring-[#0F2942]" name="remember">
                <span class="ms-2 text-sm text-[#475569]">{{ __('Keep me signed in') }}</span>
            </label>
        </div>

        <div class="pt-1">
            <x-primary-button class="w-full">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    @if (Route::has('register'))
        <p class="mt-6 border-t border-gray-200 pt-5 text-center text-sm text-[#475569]">
            New to Freightline Carriers?
            <a href="{{ route('register') }}" wire:navigate class="font-semibold text-[#0F2942] hover:text-[#E85D3F] transition">
                Create an account
            </a>
        </p>
    @endif
</div>
