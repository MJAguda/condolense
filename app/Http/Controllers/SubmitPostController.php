<?php

namespace App\Http\Controllers;

use App\Actions\ClassifyPostAction;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubmitPostController extends Controller
{
    public function __invoke(Request $request, ClassifyPostAction $classify): RedirectResponse
    {
        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:100'],
            'content' => ['required', 'string', 'min:20', 'max:2000'],
        ]);

        $post = Post::create([
            'source' => 'form',
            'author_name' => $data['author_name'],
            'content' => $data['content'],
            'posted_at' => now(),
            'is_demo' => false,
        ]);

        try {
            $classify->execute($post);
        } catch (\Throwable) {
            // Classification is best-effort — proceed even without ANTHROPIC_API_KEY
        }

        return redirect()->route('demo')->with('success', 'Post submitted! AI classification is running in the background.');
    }
}
