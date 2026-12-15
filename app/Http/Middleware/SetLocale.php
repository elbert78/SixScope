<?php

namespace App\Http\Middleware;

use App\Livewire\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Apply the signed-in user's saved language, falling back to the app default (I18N-1, I18N-2).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale;

        App::setLocale(in_array($locale, Settings::LOCALES, true) ? $locale : config('app.locale'));

        return $next($request);
    }
}
