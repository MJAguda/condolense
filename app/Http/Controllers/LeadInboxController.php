<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeadInboxController extends Controller
{
    public function __invoke(Request $request): View
    {
        Post::where('ai_signal', 'buyer')->whereNull('read_at')->update(['read_at' => now()]);

        return view('leads');
    }
}
