<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        $locales = config('kronika.locales', ['id', 'en', 'zh']);
        abort_unless(in_array($locale, $locales, true), 404);

        $request->session()->put('locale', $locale);

        return back();
    }
}
