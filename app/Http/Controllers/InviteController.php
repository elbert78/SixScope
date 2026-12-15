<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\PasswordValidationRules;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class InviteController extends Controller
{
    use PasswordValidationRules;

    public function show(string $token): Response
    {
        $invite = Invite::findValidByToken($token);

        if (! $invite || User::where('email', $invite->email)->exists()) {
            return $this->invalid();
        }

        return response()->view('auth.accept-invite', ['invite' => $invite, 'token' => $token]);
    }

    public function accept(Request $request, string $token): RedirectResponse|Response
    {
        $invite = Invite::findValidByToken($token);

        if (! $invite || User::where('email', $invite->email)->exists()) {
            return $this->invalid();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => $this->passwordRules(),
        ]);

        $user = DB::transaction(function () use ($invite, $validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $invite->email,
                'password' => Hash::make($validated['password']),
                'role' => $invite->role,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $invite->update(['accepted_at' => now()]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    private function invalid(): Response
    {
        return response()->view('auth.invite-invalid', [], 410);
    }
}
