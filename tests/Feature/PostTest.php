<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_lists_only_active_posts()
    {
        $user = User::factory()->create();

        // Active post
        $activePost = Post::factory()->create([
            'user_id' => $user->id,
            'is_draft' => false,
            'published_at' => now()->subDay(),
        ]);

        // Draft post
        Post::factory()->create([
            'is_draft' => true,
        ]);

        // Scheduled post
        Post::factory()->create([
            'is_draft' => false,
            'published_at' => now()->addDay(),
        ]);

        $response = $this->getJson(route('posts.index'));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment([
                'id' => $activePost->id,
                'title' => $activePost->title,
            ])
            ->assertJsonStructure([
                'current_page',
                'data' => [
                    [
                        'id',
                        'title',
                        'content',
                        'is_draft',
                        'published_at',
                        'user' => [
                            'id',
                            'name',
                            'email',
                        ],
                    ],
                ],
                'per_page',
                'total',
            ]);
    }

    /** @test */
    public function it_shows_an_active_post()
    {
        $post = Post::factory()->create([
            'is_draft' => false,
            'published_at' => now()->subMinute(),
        ]);

        $response = $this->getJson(route('posts.show', $post));

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $post->id,
                'title' => $post->title,
            ]);
    }

    /** @test */
    public function it_returns_404_for_draft_post()
    {
        $post = Post::factory()->create([
            'is_draft' => true,
        ]);

        $this->getJson(route('posts.show', $post))
            ->assertNotFound();
    }

    /** @test */
    public function it_returns_404_for_scheduled_post()
    {
        $post = Post::factory()->create([
            'is_draft' => false,
            'published_at' => now()->addHour(),
        ]);

        $this->getJson(route('posts.show', $post))
            ->assertNotFound();
    }

    /** @test */
    public function guest_cannot_access_create_post_page()
    {
        $this->get(route('posts.create'))
            ->assertRedirect(route('login'));
    }

    /** @test */
    public function authenticated_user_can_access_create_post_page()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('posts.create'));

        $response->assertOk()
            ->assertSee('posts.create');
    }

    /** @test */
    public function guest_cannot_store_post()
    {
        $this->post(route('posts.store'), [
            'title' => 'Test title',
            'content' => 'Test content',
        ])->assertRedirect(route('login'));
    }

    /** @test */
    public function authenticated_user_can_store_post()
    {
        $user = User::factory()->create();

        $payload = [
            'title' => 'My First Post',
            'content' => 'Post content',
            'is_draft' => true,
        ];

        $response = $this->actingAs($user)
            ->postJson(route('posts.store'), $payload);

        $response->assertCreated()
            ->assertJsonFragment([
                'title' => 'My First Post',
                'content' => 'Post content',
                'is_draft' => true,
            ]);

        $this->assertDatabaseHas('posts', [
            'title' => 'My First Post',
            'user_id' => $user->id,
        ]);
    }

    /** @test */
    public function title_and_content_are_required_when_storing_post()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('posts.store'), []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content']);
    }

    /** @test */
    public function guest_cannot_access_edit_post_page()
    {
        $post = Post::factory()->create();

        $this->get(route('posts.edit', $post))
            ->assertRedirect(route('login'));
    }

    /** @test */
    public function non_author_cannot_access_edit_post_page()
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $author->id,
        ]);

        $this->actingAs($otherUser)
            ->get(route('posts.edit', $post))
            ->assertForbidden();
    }

    /** @test */
    public function author_can_access_edit_post_page()
    {
        $author = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $author->id,
        ]);

        $response = $this->actingAs($author)
            ->get(route('posts.edit', $post));

        $response->assertOk()
            ->assertSee('posts.edit');
    }

    /** @test */
    public function non_author_cannot_update_post()
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Old title',
        ]);

        $this->actingAs($otherUser)
            ->putJson(route('posts.update', $post), [
                'title' => 'New title',
                'content' => 'Updated content',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Old title',
        ]);
    }

    /** @test */
    public function author_can_update_post()
    {
        $author = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Old title',
        ]);

        $response = $this->actingAs($author)
            ->putJson(route('posts.update', $post), [
                'title' => 'Updated title',
                'content' => 'Updated content',
                'is_draft' => false,
            ]);

        $response->assertOk()
            ->assertJsonFragment([
                'title' => 'Updated title',
                'content' => 'Updated content',
            ]);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated title',
        ]);
    }

    /** @test */
    public function non_author_cannot_delete_post()
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $author->id,
        ]);

        $this->actingAs($otherUser)
            ->delete(route('posts.destroy', $post))
            ->assertForbidden();

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
        ]);
    }

    /** @test */
    public function author_can_delete_post()
    {
        $author = User::factory()->create();

        $post = Post::factory()->create([
            'user_id' => $author->id,
        ]);

        $response = $this->actingAs($author)
            ->delete(route('posts.destroy', $post));

        $response->assertNoContent();

        $this->assertDatabaseMissing('posts', [
            'id' => $post->id,
        ]);
    }
}
