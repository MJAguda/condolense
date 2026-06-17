<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LeadInboxController
{
    public function __invoke(): View
    {
        return view('leads');
    }
}
