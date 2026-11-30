<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentTest extends TestCase
{
    protected Game $game;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        if (
            !app()->environment('testing') ||
            config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:' ||
            !empty(config('database.connections.sqlite.url'))
        ) {
            throw new \RuntimeException(
                'Testy wymagaja izolowanej bazy SQLite.'
            );
        }

        foreach (DB::select('PRAGMA database_list') as $database) {
            if (!empty($database->file)) {
                throw new \RuntimeException(
                    'Baza testowa nie jest w pamieci.'
                );
            }
        }

        config(['cache.default' => 'array']);

        $this->artisan('migrate', [
            '--force' => true,
        ])->assertExitCode(0);

        $this->user = User::factory()->create();

        $this->game = new Game();

        $this->game->forceFill([
            'title' => 'Gra testowa',
            'slug' => 'gra-testowa',
            'description' => 'Opis gry testowej',
            'is_active' => true,
        ])->save();
    }

    public function test_guest_can_read_comments(): void
    {
        $this->getJson(
            "/api/games/{$this->game->id}/comments"
        )->assertOk()
         ->assertJsonStructure([
             'data',
             'current_page',
             'total',
         ]);
    }

    public function test_guest_cannot_create_comment(): void
    {
        $this->postJson(
            "/api/games/{$this->game->id}/comments",
            ['content' => 'Komentarz testowy']
        )->assertUnauthorized();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_user_can_create_comment(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson(
            "/api/games/{$this->game->id}/comments",
            ['content' => 'Moja opinia o grze']
        )->assertCreated();

        $this->assertDatabaseHas('comments', [
            'user_id' => $this->user->id,
            'game_id' => $this->game->id,
            'content' => 'Moja opinia o grze',
        ]);
    }

    public function test_empty_comment_is_rejected(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson(
            "/api/games/{$this->game->id}/comments",
            ['content' => '']
        )->assertUnprocessable()
         ->assertJsonValidationErrors('content');
    }

    public function test_long_comment_is_rejected(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson(
            "/api/games/{$this->game->id}/comments",
            ['content' => str_repeat('a', 1001)]
        )->assertUnprocessable()
         ->assertJsonValidationErrors('content');
    }

    public function test_user_can_update_own_comment(): void
    {
        Sanctum::actingAs($this->user);

        $comment = $this->createComment();

        $this->patchJson(
            "/api/comments/{$comment->id}",
            ['content' => 'Zmieniony komentarz']
        )->assertOk();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Zmieniony komentarz',
        ]);
    }

    public function test_user_cannot_update_other_comment(): void
    {
        $comment = $this->createComment();

        Sanctum::actingAs(User::factory()->create());

        $this->patchJson(
            "/api/comments/{$comment->id}",
            ['content' => 'Nieautoryzowana zmiana']
        )->assertNotFound();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'content' => 'Komentarz testowy',
        ]);
    }

    public function test_user_can_delete_own_comment(): void
    {
        Sanctum::actingAs($this->user);

        $comment = $this->createComment();

        $this->deleteJson(
            "/api/comments/{$comment->id}"
        )->assertOk();

        $this->assertDatabaseMissing('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_user_cannot_delete_other_comment(): void
    {
        $comment = $this->createComment();

        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson(
            "/api/comments/{$comment->id}"
        )->assertNotFound();

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
        ]);
    }

    public function test_comment_rate_limit(): void
    {
        Sanctum::actingAs($this->user);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson(
                "/api/games/{$this->game->id}/comments",
                ['content' => 'Komentarz numer '.$i]
            )->assertCreated();
        }

        $this->postJson(
            "/api/games/{$this->game->id}/comments",
            ['content' => 'Jedenasty komentarz']
        )->assertStatus(429);

        $this->assertDatabaseCount('comments', 10);
    }

    private function createComment(): Comment
    {
        return Comment::create([
            'user_id' => $this->user->id,
            'game_id' => $this->game->id,
            'content' => 'Komentarz testowy',
        ]);
    }
}
