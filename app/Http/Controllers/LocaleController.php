<?php

namespace App\Http\Controllers;

use App\Livewire\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * Save the sidebar language choice on the user record (I18N-2) and return to the page.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(Settings::LOCALES)],
        ]);

        $request->user()->update($validated);

        return redirect()->back();
    }
}
