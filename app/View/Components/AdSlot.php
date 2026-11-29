<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AdSlot extends Component
{
    public function __construct(public string $type = 'leaderboard') {}

    public function render(): View
    {
        return view('components.ad-slot');
    }
}
