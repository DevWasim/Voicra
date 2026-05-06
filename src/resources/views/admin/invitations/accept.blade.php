<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Voicra Admin Invitation</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #1a1a2e; color: #f5f0e8; font-family: ui-sans-serif, system-ui, sans-serif; }
        main { width: min(32rem, calc(100vw - 2rem)); }
        label { display: block; margin-top: 1rem; color: #8fada8; }
        input { box-sizing: border-box; width: 100%; margin-top: .35rem; padding: .85rem 1rem; border: 1px solid #c9956c; border-radius: .5rem; background: #f5f0e8; color: #1a1a2e; }
        button { margin-top: 1.25rem; width: 100%; padding: .9rem 1rem; border: 0; border-radius: .5rem; background: #c9956c; color: #1a1a2e; font-weight: 700; cursor: pointer; }
        .secret { word-break: break-all; background: rgba(245,240,232,.12); padding: .75rem; border-radius: .5rem; }
        .error { color: #ffb4a8; }
    </style>
</head>
<body>
    <main>
        <h1>Voicra Admin</h1>
        <p>Control your memorial universe</p>
        <p>Set your password, add this TOTP secret to your authenticator app, then enter the current code.</p>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <p class="secret">{{ $secret }}</p>
        <p><a style="color:#8fada8" href="{{ $qrUrl }}">Open authenticator QR URL</a></p>

        <form method="post" action="{{ URL::temporarySignedRoute('admin.invitation.accept.post', now()->addMinutes(30), ['invitation' => $invitation->id, 'token' => $token]) }}">
            @csrf
            <input type="hidden" name="two_factor_secret" value="{{ $secret }}">

            <label>Password
                <input name="password" type="password" required autocomplete="new-password">
            </label>

            <label>Confirm Password
                <input name="password_confirmation" type="password" required autocomplete="new-password">
            </label>

            <label>Authenticator Code
                <input name="totp_code" inputmode="numeric" required minlength="6" maxlength="6">
            </label>

            <button type="submit">Create Admin Account</button>
        </form>
    </main>
</body>
</html>
