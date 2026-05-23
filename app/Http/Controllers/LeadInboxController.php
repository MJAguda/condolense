<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadInboxController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('leads');
    }
}
