<?php

namespace App\Http\Controllers;

use App\Actions\DraftOutreachAction;
use App\Models\Lead;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function draft(Post $post, DraftOutreachAction $draft): JsonResponse
    {
        abort_if($post->user_id !== null && $post->user_id !== auth()->id(), 403);

        try {
            $lead = $draft->execute($post, auth()->user());

            return response()->json(['message' => $lead->drafted_message]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Draft failed: '.$e->getMessage()], 500);
        }
    }

    public function status(Request $request, Lead $lead): JsonResponse
    {
        abort_if($lead->user_id !== null && $lead->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'status' => ['required', 'in:new,contacted,replied,qualified,converted,dismissed'],
        ]);

        $lead->update(['status' => $data['status']]);

        return response()->json(['status' => $lead->status]);
    }
}
