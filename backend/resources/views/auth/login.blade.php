<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | Meta Ads Billing</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
</head>
<body>
    <main class="auth-shell">
        <section class="auth-panel" aria-labelledby="login-title">
            <div class="brand">
                <span class="brand-mark"><i data-lucide="chart-no-axes-combined"></i></span>
                <span>Meta Ads Billing</span>
            </div>
            <h1 id="login-title">Sign in</h1>
            <p class="muted">Admin workspace</p>
            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <label class="field">
                    <span>Email</span>
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label class="field">
                    <span>Password</span>
                    <input type="password" name="password" autocomplete="current-password" required>
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <button class="button button-primary button-full" type="submit">
                    <i data-lucide="log-in"></i> Sign in
                </button>
            </form>
        </section>
    </main>
    <script src="https://unpkg.com/lucide@latest" defer></script>
    <script defer>window.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());</script>
</body>
</html>
