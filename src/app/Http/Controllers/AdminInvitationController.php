<?php

namespace App\Http\Controllers;

use App\Models\AdminInvitation;
use App\Models\AdminUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use PragmaRX\Google2FALaravel\Facade as Google2FA;

class AdminInvitationController extends Controller
{
    public function show(Request $request, AdminInvitation $invitation, string $token)
    {
        abort_unless($request->hasValidSignature(), 403);
        $this->authorizeInvitation($invitation, $token);

        $secret = Google2FA::generateSecretKey();
        $qrUrl = Google2FA::getQRCodeUrl('Voicra Admin', $invitation->email, $secret);

        return view('admin.invitations.accept', compact('invitation', 'token', 'secret', 'qrUrl'));
    }

    public function accept(Request $request, AdminInvitation $invitation, string $token): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403);
        $this->authorizeInvitation($invitation, $token);

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
            'two_factor_secret' => ['required', 'string'],
            'totp_code' => ['required', 'digits:6'],
        ]);

        abort_unless(Google2FA::verifyKey($data['two_factor_secret'], $data['totp_code']), 422, 'Invalid authenticator code.');

        $recoveryCodes = collect(range(1, 8))
            ->map(fn () => Str::upper(Str::random(10) . '-' . Str::random(10)))
            ->all();

        $admin = AdminUser::create([
            'name' => $invitation->name,
            'email' => $invitation->email,
            'email_verified_at' => now(),
            'password' => $data['password'],
            'two_factor_secret' => $data['two_factor_secret'],
            'two_factor_recovery_codes' => collect($recoveryCodes)->map(fn (string $code) => Hash::make($code))->all(),
            'two_factor_confirmed_at' => now(),
            'is_active' => true,
            'role' => $invitation->role,
        ]);

        $admin->assignRole($invitation->role);
        $invitation->update(['accepted_at' => now()]);

        activity('admin-security')
            ->performedOn($admin)
            ->log('admin_invitation_accepted');

        return redirect('/voicra-admin/login')
            ->with('status', 'Admin account created. Store your recovery codes securely: ' . implode(', ', $recoveryCodes));
    }

    private function authorizeInvitation(AdminInvitation $invitation, string $token): void
    {
        abort_if($invitation->accepted_at !== null, 410);
        abort_if($invitation->expires_at->isPast(), 410);
        abort_unless(Hash::check($token, $invitation->token_hash), 403);
    }
}
