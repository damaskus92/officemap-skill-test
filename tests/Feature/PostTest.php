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
}
