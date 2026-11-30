<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\CommentLike;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CommentLikeController extends Controller
{
    public function store(
        Request $request,
        int $commentId
    ): JsonResponse {
        return $this->changeLike(
            $request,
            $commentId,
            true
        );
    }

    public function destroy(
        Request $request,
        int $commentId
    ): JsonResponse {
        return $this->changeLike(
            $request,
            $commentId,
            false
        );
    }

    private function changeLike(
        Request $request,
        int $commentId,
        bool $liked
    ): JsonResponse {
        return DB::transaction(function () use (
            $request,
            $commentId,
            $liked
        ) {
            $comment = Comment::whereHas(
                'game',
                function ($query) {
                    $query->where('is_active', true);
                }
            )
                ->lockForUpdate()
                ->findOrFail($commentId);

            $userId = $request->user()->id;

            if ($liked) {
                CommentLike::firstOrCreate([
                    'user_id' => $userId,
                    'comment_id' => $comment->id,
                ]);
            } else {
                CommentLike::where(
                    'user_id',
                    $userId
                )
                    ->where(
                        'comment_id',
                        $comment->id
                    )
                    ->delete();
            }

            return response()->json([
                'comment_id' => $comment->id,
                'liked_by_me' => $liked,
                'likes_count' => $comment->likes()->count(),
            ]);
        });
    }
}
