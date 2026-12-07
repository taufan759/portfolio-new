<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_lists_published_posts_in_their_own_language(): void
    {
        Post::create(['slug' => 'catatan', 'title_id' => 'Catatan Saya', 'excerpt_id' => 'Isi', 'body_id' => 'Isi', 'published_at' => now()->subDay(), 'is_published' => true]);
        Post::create(['slug' => 'draft', 'title' => 'Draft', 'body' => 'x', 'published_at' => now()->subDay(), 'is_published' => false]);

        $xml = $this->get('/feed.xml')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->getContent();

        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('<title>Catatan Saya</title>', $xml);
        $this->assertStringContainsString('/id/blog/catatan', $xml);
        $this->assertStringNotContainsString('Draft', $xml);
    }

    public function test_indexnow_key_is_hidden_until_configured(): void
    {
        $this->get('/indexnow.txt')->assertNotFound();

        config(['seo.indexnow_key' => 'abc12345']);
        $this->get('/indexnow.txt')->assertOk()->assertSee('abc12345');
    }
}
