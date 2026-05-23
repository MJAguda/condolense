<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LeadInboxController extends Controller
{
    public function __invoke(): View
    {
        return view('leads');
    }
}
