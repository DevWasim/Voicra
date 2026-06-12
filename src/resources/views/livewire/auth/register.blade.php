<div class="auth-card">
    <h1 class="auth-title serif">Begin a memorial.</h1>
    <p class="auth-sub">Free forever. No card required.</p>

    <form wire:submit="register" class="auth-form">
        <div class="field">
            <label for="name">Full name</label>
            <input
                wire:model="name"
                id="name"
                type="text"
                placeholder="Your name"
                required
                autofocus
                autocomplete="name"
            >
            @error('name') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="email">Email</label>
            <input
                wire:model="email"
                id="email"
                type="email"
                placeholder="you@example.com"
                required
                autocomplete="username"
            >
            @error('email') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        <div class="field" x-data="{ show: false }">
            <label for="password">Password</label>
            <div class="input-wrap">
                <input
                    wire:model="password"
                    id="password"
                    type="password"
                    x-bind:type="show ? 'text' : 'password'"
                    placeholder="••••••••"
                    required
                    autocomplete="new-password"
                >
                <button type="button" class="eye" x-on:click="show = !show" aria-label="Toggle password visibility">
                    <svg x-show="!show" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="show" x-cloak width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
            </div>
            @error('password') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input
                wire:model="password_confirmation"
                id="password_confirmation"
                type="password"
                placeholder="••••••••"
                required
                autocomplete="new-password"
            >
            @error('password_confirmation') <span class="field-error">{{ $message }}</span> @enderror
        </div>

        <button type="submit" class="auth-btn" wire:loading.attr="disabled">
            <span wire:loading.remove>Create account</span>
            <span wire:loading>Creating…</span>
        </button>
    </form>

    <p class="auth-alt">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</div>
