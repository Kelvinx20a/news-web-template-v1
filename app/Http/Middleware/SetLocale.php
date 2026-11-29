<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale', config('kronika.default_locale'));
        $locales = config('kronika.locales', ['id', 'en', 'zh']);

        App::setLocale(in_array($locale, $locales, true) ? $locale : config('kronika.default_locale'));

        return $next($request);
    }
}
