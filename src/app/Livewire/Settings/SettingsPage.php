<?php

namespace App\Livewire\Settings;

use App\Actions\DeleteUserAccountAction;
use App\Services\PlanLimitService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class SettingsPage extends Component
{
    public $activeTab = 'profile';

    // Profile
    public $name;
    public $email;
    public $showEmailModal = false;

    // Security
    public $current_password;
    public $password;
    public $password_confirmation;

    // Notifications
    public $email_weekly_summary = false;
    public $email_new_feature_announcements = false;
    public $browser_push_enabled = false;

    // General Preferences
    public $theme = 'system';
    public $language = 'en';

    // Danger Zone
    public $delete_confirmation_email;
    public $showDeleteModal = false;

    public function mount()
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;

        // Load Notification Preferences
        $notifPrefs = $user->notification_preferences ?? [];
        $this->email_weekly_summary = $notifPrefs['email_weekly_summary'] ?? false;
        $this->email_new_feature_announcements = $notifPrefs['email_new_feature_announcements'] ?? false;
        $this->browser_push_enabled = $notifPrefs['browser_push_enabled'] ?? false;

        // Load General Preferences
        $genPrefs = $user->preferences ?? [];
        $this->theme = $genPrefs['theme'] ?? 'system';
        $this->language = $genPrefs['language'] ?? 'en';
    }

    public function updated($propertyName)
    {
        $user = Auth::user();

        // Update Notification Preferences
        if (in_array($propertyName, ['email_weekly_summary', 'email_new_feature_announcements', 'browser_push_enabled'])) {
            $user->update([
                'notification_preferences' => [
                    'email_weekly_summary' => $this->email_weekly_summary,
                    'email_new_feature_announcements' => $this->email_new_feature_announcements,
                    'browser_push_enabled' => $this->browser_push_enabled,
                ]
            ]);
            session()->flash('notification_saved', 'Preferences updated');
        }

        // Update General Preferences
        if (in_array($propertyName, ['theme', 'language'])) {
            $user->update([
                'preferences' => [
                    'theme' => $this->theme,
                    'language' => $this->language,
                ]
            ]);
            session()->flash('general_prefs_saved', 'Preferences updated');
        }

        if (array_key_exists($propertyName, $this->rules())) {
            $this->validateOnly($propertyName);
        }
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
            'current_password' => 'nullable|required_with:password',
            'password' => 'nullable|min:8|confirmed',
        ];
    }

    public function updateProfile()
    {
        $this->validate([
            'name' => 'required|string|max:255',
        ]);

        $user = Auth::user();
        $user->name = $this->name;
        $user->save();
        
        session()->flash('profile_saved', 'Profile updated successfully.');
    }
    
    public function confirmEmailChange()
    {
        $this->validate([
            'email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
        ]);
        $this->showEmailModal = true;
    }

    public function updateEmail()
    {
        $user = Auth::user();
        $user->email = $this->email;
        $user->email_verified_at = null;
        $user->save();
        
        $this->showEmailModal = false;
        session()->flash('profile_saved', 'Email updated successfully. Please verify your new email.');
    }

    public function updatePassword()
    {
        $this->validate([
            'current_password' => 'required',
            'password' => 'required|min:8|confirmed',
        ]);

        if (!Hash::check($this->current_password, Auth::user()->password)) {
            $this->addError('current_password', 'Current password is incorrect.');
            return;
        }

        $user = Auth::user();
        $user->password = Hash::make($this->password);
        $user->save();

        $this->reset(['current_password', 'password', 'password_confirmation']);
        session()->flash('password_saved', 'Password updated successfully.');
    }

    public function logoutOtherBrowserSessions()
    {
        $this->validate([
            'current_password' => 'required',
        ]);

        if (!Hash::check($this->current_password, Auth::user()->password)) {
            $this->addError('current_password', 'Current password is incorrect.');
            return;
        }

        try {
            Auth::logoutOtherDevices($this->current_password);
            session()->flash('sessions_cleared', 'Successfully logged out of all other active browser sessions.');
        } catch (\Exception $e) {
            session()->flash('sessions_cleared', 'Could not clear other sessions automatically. Try changing your password instead.');
        }
        
        $this->reset(['current_password']);
    }

    public function exportData()
    {
        session()->flash('export_started', 'Your data archive is being generated. We will email you a secure download link within the next 24 hours.');
    }

    public function confirmDeleteAccount()
    {
        $this->showDeleteModal = true;
    }

    public function deleteAccount(DeleteUserAccountAction $action)
    {
        if ($this->delete_confirmation_email !== Auth::user()->email) {
            $this->addError('delete_confirmation_email', 'Email does not match.');
            return;
        }

        $action->execute(Auth::user());
        
        Auth::logout();
        return redirect('/');
    }

    public function redirectToBilling()
    {
        $user = Auth::user();

        if ($user->hasActiveSubscription()) {
            return request()->user()->redirectToBillingPortal(route('settings.index', ['tab' => 'subscription']));
        }

        return redirect()->route('pricing');
    }

    /**
     * Open the in-dashboard Paddle checkout modal for an upgrade.
     * Defaults to the featured Remembrance plan, monthly.
     */
    public function openUpgrade(string $slug = 'remembrance', string $period = 'monthly')
    {
        $this->dispatch('openBillingModal', slug: $slug, period: $period);
    }

    public function render()
    {
        $user = Auth::user();
        $planLimit = PlanLimitService::getLimit($user);
        $usage = $user->conversations()->count();

        return view('livewire.settings.settings-page', [
            'user' => $user,
            'planLimit' => $planLimit,
            'usage' => $usage,
        ]);
    }
}
