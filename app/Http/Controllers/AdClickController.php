<?php

namespace App\Http\Controllers;

use App\Models\Ad;

class AdClickController extends Controller
{
    public function __invoke(Ad $ad)
    {
        $url = $ad->target_url;
        abort_unless(str_starts_with($url, 'http://') || str_starts_with($url, 'https://'), 404);

        $ad->increment('clicks');

        return redirect()->away($url);
    }
}
