<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentReplyTest extends TestCase
{
    private User $author;
    private User $otherUser;
    private Game $game;
    private Comment $parent;

    protected function setUp(): void
    {
        parent::setUp();

        // ZABEZPIECZENIE BAZY TESTOWEJ

        if (
            !app()->environment('testing') ||
            config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:' ||
            !empty(config('database.connections.sqlite.url'))
        ) {
            throw new \RuntimeException(
                'Testy wymagaja SQLite :memory:'
            );
        }

        $databases = DB::select('PRAGMA database_list');

        foreach ($databases as $database) {
            if (!empty($database->file)) {
                throw new \RuntimeException(
                    'Wykryto baze zapisana na dysku.'
                );
            }
        }

        config(['cache.default' => 'array']);

        $this->artisan('migrate', [
            '--force' => true
        ])->assertExitCode(0);

        $this->author = User::factory()->create();

        $this->otherUser = User::factory()->create();

        $this->game = new Game();

        $this->game->forceFill([
            'title' => 'Gra testowa',
            'slug' => 'gra-testowa',
            'description' => 'Opis gry testowej',
            'is_active' => true,
        ]);

        $this->game->save();

        $this->parent = Comment::create([
            'user_id' => $this->author->id,
            'game_id' => $this->game->id,
            'parent_id' => null,
            'content' => 'Komentarz glowny',
        ]);
    }

    private function createReply(): Comment
    {
        return Comment::create([
            'user_id' => $this->author->id,
            'game_id' => $this->game->id,
            'parent_id' => $this->parent->id,
            'content' => 'Testowa odpowiedz',
        ]);
    }

    private function repliesUrl(): string
    {
        return "/api/comments/{$this->parent->id}/replies";
    }

    // TEST 1

    public function test_guest_can_read_replies(): void
    {
        $reply = $this->createReply();

        $this->getJson($this->repliesUrl())
            ->assertOk()
            ->assertJsonPath('data.0.id', $reply->id)
            ->assertJsonPath('total', 1);
    }

    // TEST 2

    public function test_guest_cannot_create_reply(): void
    {
        $this->postJson($this->repliesUrl(), [
            'content' => 'Odpowiedz goscia',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('comments', 1);
    }

    // TEST 3

    public function test_user_can_create_reply(): void
    {
        Sanctum::actingAs($this->otherUser);

        $this->postJson($this->repliesUrl(), [
            'content' => 'Nowa odpowiedz',
        ])
            ->assertCreated()
            ->assertJsonPath(
                'comment.parent_id',
                $this->parent->id
            );

        $this->assertDatabaseHas('comments', [
            'user_id' => $this->otherUser->id,
            'game_id' => $this->game->id,
            'parent_id' => $this->parent->id,
            'content' => 'Nowa odpowiedz',
        ]);
    }

    // TEST 4

    public function test_empty_reply_is_rejected(): void
    {
        Sanctum::actingAs($this->author);

        $this->postJson($this->repliesUrl(), [
            'content' => '',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content');
    }

    // TEST 5

    public function test_long_reply_is_rejected(): void
    {
        Sanctum::actingAs($this->author);

        $this->postJson($this->repliesUrl(), [
            'content' => str_repeat('a', 1001),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content');
    }

    // TEST 6

    public function test_nested_reply_is_rejected(): void
    {
        Sanctum::actingAs($this->author);

        $reply = $this->createReply();

        $this->postJson(
            "/api/comments/{$reply->id}/replies",
            ['content' => 'Kolejny poziom']
        )->assertNotFound();
    }

    // TEST 7

    public function test_missing_parent_is_rejected(): void
    {
        Sanctum::actingAs($this->author);

        $this->postJson(
            '/api/comments/999999/replies',
            ['content' => 'Test']
        )->assertNotFound();
    }

    // TEST 8

    public function test_owner_can_update_reply(): void
    {
        Sanctum::actingAs($this->author);

        $reply = $this->createReply();

        $this->patchJson(
            "/api/comments/{$reply->id}",
            ['content' => 'Zmieniona odpowiedz']
        )->assertOk();

        $this->assertDatabaseHas('comments', [
            'id' => $reply->id,
            'content' => 'Zmieniona odpowiedz',
        ]);
    }

    // TEST 9

    public function test_other_user_cannot_update_reply(): void
    {
        Sanctum::actingAs($this->otherUser);

        $reply = $this->createReply();

        $this->patchJson(
            "/api/comments/{$reply->id}",
            ['content' => 'Nieuprawniona zmiana']
        )->assertNotFound();

        $this->assertDatabaseHas('comments', [
            'id' => $reply->id,
            'content' => 'Testowa odpowiedz',
        ]);
    }

    // TEST 10

    public function test_owner_can_delete_reply(): void
    {
        Sanctum::actingAs($this->author);

        $reply = $this->createReply();

        $this->deleteJson(
            "/api/comments/{$reply->id}"
        )->assertOk();

        $this->assertDatabaseMissing('comments', [
            'id' => $reply->id,
        ]);

        $this->assertDatabaseHas('comments', [
            'id' => $this->parent->id,
        ]);
    }

    // TEST 11

    public function test_other_user_cannot_delete_reply(): void
    {
        Sanctum::actingAs($this->otherUser);

        $reply = $this->createReply();

        $this->deleteJson(
            "/api/comments/{$reply->id}"
        )->assertNotFound();

        $this->assertDatabaseHas('comments', [
            'id' => $reply->id,
        ]);
    }

    // TEST 12

    public function test_deleting_parent_removes_replies(): void
    {
        Sanctum::actingAs($this->author);

        $reply = $this->createReply();

        $this->deleteJson(
            "/api/comments/{$this->parent->id}"
        )->assertOk();

        $this->assertDatabaseMissing('comments', [
            'id' => $this->parent->id,
        ]);

        $this->assertDatabaseMissing('comments', [
            'id' => $reply->id,
        ]);
    }

    // TEST 13

    public function test_parent_contains_replies_count(): void
    {
        $this->createReply();
        $this->createReply();

        $this->getJson(
            "/api/games/{$this->game->id}/comments"
        )
            ->assertOk()
            ->assertJsonPath(
                'data.0.replies_count',
                2
            );
    }

    // TEST 14

    public function test_replies_are_not_main_comments(): void
    {
        $this->createReply();
        $this->createReply();

        $this->getJson(
            "/api/games/{$this->game->id}/comments"
        )
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 1)
            ->assertJsonPath(
                'data.0.id',
                $this->parent->id
            );
    }
}