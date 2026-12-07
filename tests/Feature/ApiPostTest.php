<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiPostTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_posts_need_the_key_publish_and_skip_repeated_sources(): void
    {
        config(['services.post_api.key' => 'rahasia']);
        $payload = ['title_id' => 'Agen AI di Laravel', 'body_id' => "Isi **artikel**.", 'source_url' => 'https://example.com/a'];

        $this->postJson('/api/posts', $payload)->assertStatus(401);
        $this->postJson('/api/posts', $payload, ['X-API-KEY' => 'salah'])->assertStatus(401);

        $this->postJson('/api/posts', $payload, ['X-API-KEY' => 'rahasia'])
            ->assertCreated()->assertJson(['slug' => 'agen-ai-di-laravel', 'published' => true]);
        $this->postJson('/api/posts', $payload, ['X-API-KEY' => 'rahasia'])->assertOk()->assertJson(['created' => false]);

        $this->assertSame(1, Post::count());
        $this->get('/id/blog/agen-ai-di-laravel')->assertOk()->assertSee('Agen AI di Laravel');
    }

    public function test_api_is_closed_without_a_configured_key(): void
    {
        config(['services.post_api.key' => null]);
        $this->postJson('/api/posts', ['title' => 'x', 'body' => 'y'], ['X-API-KEY' => ''])->assertStatus(401);
    }
}
