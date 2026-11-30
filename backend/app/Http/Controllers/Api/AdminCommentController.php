<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AdminCommentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($validated['search'] ?? '');
        $query = Comment::with(['user:id,name', 'game:id,title'])->withCount(['likes', 'replies']);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('content', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('game', fn ($g) => $g->where('title', 'like', '%'.$search.'%'));
            });
        }
        return response()->json($query->latest()->orderByDesc('id')->paginate(20));
    }

    public function destroy(int $commentId): JsonResponse
    {
        Comment::findOrFail($commentId)->delete();
        return response()->json(['message' => 'Komentarz usunięty.']);
    }
}
