<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Receives articles from the n8n workflow. Bodies are Markdown; the blog renders them with raw HTML stripped. */
class PostController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $key = (string) config('services.post_api.key');

        if ($key === '' || ! hash_equals($key, (string) $request->header('X-API-KEY'))) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'title' => 'required_without:title_id|nullable|string|max:255',
            'title_id' => 'required_without:title|nullable|string|max:255',
            'excerpt' => 'nullable|string|max:500',
            'excerpt_id' => 'nullable|string|max:500',
            'body' => 'required_with:title|nullable|string',
            'body_id' => 'required_with:title_id|nullable|string',
            'slug' => 'nullable|alpha_dash|max:200',
            'source_url' => 'nullable|url|max:255',
            'published_at' => 'nullable|date',
            'status' => 'nullable|in:publish,draft',
        ]);

        // n8n may resend the same source after its memory is reset; answer with the existing post.
        if (filled($data['source_url'] ?? null) && $existing = Post::where('source_url', $data['source_url'])->first()) {
            return response()->json(['created' => false, 'slug' => $existing->slug]);
        }

        $slug = Str::slug($data['slug'] ?? $data['title_id'] ?? $data['title']);
        if (Post::where('slug', $slug)->exists()) {
            $slug .= '-'.now()->format('YmdHis');
        }

        $post = Post::create([
            ...collect($data)->except(['slug', 'status', 'published_at'])->all(),
            'slug' => $slug,
            'published_at' => $data['published_at'] ?? now(),
            'is_published' => ($data['status'] ?? 'publish') === 'publish',
        ]);

        return response()->json(['created' => true, 'slug' => $post->slug, 'published' => $post->is_published], 201);
    }
}
