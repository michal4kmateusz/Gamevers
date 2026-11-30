<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CommentController extends Controller
{
    // POBIERANIE KOMENTARZY GLOWNYCH

    public function index(int $gameId): JsonResponse
    {
        $game = Game::where('is_active', true)
            ->findOrFail($gameId);

        $comments = $game->comments()
            ->whereNull('parent_id')
            ->with('user:id,name')
            ->withCount('replies')
            ->latest()
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json($comments);
    }

    // DODAWANIE KOMENTARZA GLOWNEGO

    public function store(
        Request $request,
        int $gameId
    ): JsonResponse
    {
        $game = Game::where('is_active', true)
            ->findOrFail($gameId);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
        ]);

        $comment = $game->comments()->create([
            'user_id' => $request->user()->id,
            'parent_id' => null,
            'content' => $validated['content'],
        ]);

        $comment->load('user:id,name');
        $comment->loadCount('replies');

        return response()->json([
            'message' => 'Komentarz został dodany.',
            'comment' => $comment,
        ], 201);
    }

    // POBIERANIE ODPOWIEDZI

    public function replies(
        int $commentId
    ): JsonResponse
    {
        $parent = Comment::whereNull('parent_id')
            ->whereHas('game', function ($query) {
                $query->where('is_active', true);
            })
            ->findOrFail($commentId);

        $replies = $parent->replies()
            ->where('game_id', $parent->game_id)
            ->with('user:id,name')
            ->oldest()
            ->orderBy('id')
            ->paginate(10);

        return response()->json($replies);
    }

    // DODAWANIE ODPOWIEDZI

    public function storeReply(
        Request $request,
        int $commentId
    ): JsonResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
        ]);

        $reply = DB::transaction(function () use (
            $request,
            $commentId,
            $validated
        ) {
            $parent = Comment::whereNull('parent_id')
                ->whereHas('game', function ($query) {
                    $query->where('is_active', true);
                })
                ->lockForUpdate()
                ->findOrFail($commentId);

            return $parent->replies()->create([
                'user_id' => $request->user()->id,
                'game_id' => $parent->game_id,
                'content' => $validated['content'],
            ]);
        });

        $reply->load('user:id,name');

        return response()->json([
            'message' => 'Odpowiedź została dodana.',
            'comment' => $reply,
        ], 201);
    }

    // EDYTOWANIE KOMENTARZA LUB ODPOWIEDZI

    public function update(
        Request $request,
        int $commentId
    ): JsonResponse
    {
        $comment = Comment::where(
            'user_id',
            $request->user()->id
        )
            ->whereHas('game', function ($query) {
                $query->where('is_active', true);
            })
            ->findOrFail($commentId);

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
        ]);

        $comment->update([
            'content' => $validated['content'],
        ]);

        $comment->load('user:id,name');
        $comment->loadCount('replies');

        return response()->json([
            'message' => 'Komentarz został zaktualizowany.',
            'comment' => $comment,
        ]);
    }

    // USUWANIE KOMENTARZA LUB ODPOWIEDZI

    public function destroy(
        Request $request,
        int $commentId
    ): JsonResponse
    {
        $comment = Comment::where(
            'user_id',
            $request->user()->id
        )->findOrFail($commentId);

        $comment->delete();

        return response()->json([
            'message' => 'Komentarz został usunięty.',
        ]);
    }
}