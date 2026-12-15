<?php

namespace App\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Component;

class Settings extends Component
{
    public const LOCALES = ['en', 'id'];

    public string $name = '';

    public string $email = '';

    public string $locale = 'en';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $twoFactorCode = '';

    public bool $showRecoveryCodes = false;

    public ?string $profileMessage = null;

    public ?string $passwordMessage = null;

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->locale = Auth::user()->locale;
    }

    public function updateProfile(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $user->update($validated);
        $this->profileMessage = __('settings.profile_updated');
    }

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        Auth::user()->update(['password' => Hash::make($this->password)]);

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->passwordMessage = __('settings.password_updated');
    }

    public function updateLocale(): void
    {
        $validated = $this->validate([
            'locale' => ['required', Rule::in(self::LOCALES)],
        ]);

        Auth::user()->update($validated);

        // The sidebar and top bar sit outside this component, so reload the page in the new language.
        app()->setLocale($validated['locale']);
        session()->flash('status', __('settings.locale_updated'));
        $this->redirectRoute('settings');
    }

    public function enableTwoFactor(EnableTwoFactorAuthentication $enable): void
    {
        $this->authorizeAdmin();

        $enable(Auth::user());
        $this->reset('twoFactorCode');
        $this->showRecoveryCodes = false;
    }

    public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirm): void
    {
        $this->authorizeAdmin();

        $confirm(Auth::user(), $this->twoFactorCode);
        $this->reset('twoFactorCode');
        $this->showRecoveryCodes = true;
    }

    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generate): void
    {
        $this->authorizeAdmin();

        $generate(Auth::user());
        $this->showRecoveryCodes = true;
    }

    public function disableTwoFactor(DisableTwoFactorAuthentication $disable): void
    {
        $this->authorizeAdmin();

        $disable(Auth::user());
        $this->reset('twoFactorCode');
        $this->showRecoveryCodes = false;
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::user()->isAdmin(), 403);
    }

    public function render()
    {
        $user = Auth::user()->fresh();

        return view('livewire.settings', [
            'user' => $user,
            'twoFactorPending' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
            'twoFactorEnabled' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null,
        ])->layout('components.layouts.app', [
            'title' => __('settings.title'),
            'breadcrumbs' => [__('settings.title')],
        ]);
    }
}
