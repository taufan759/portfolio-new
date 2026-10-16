<?php

namespace App\Http\Controllers;

use App\Http\Middleware\TrackVisit;
use App\Models\PageView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Reports sent by the page's own script: "it ran", "a person touched the page", and link clicks. */
class TrackController extends Controller
{
    public function alive(Request $request)
    {
        try {
            $data = $request->validate(['path' => 'required|string|max:255', 'type' => 'required|in:js,human']);
            $id = PageView::where('visitor', TrackVisit::visitorHash($request))
                ->where('path', '/'.ltrim($data['path'], '/'))
                ->where('created_at', '>=', now()->subMinutes(30))
                ->orderByDesc('id')->value('id');
            if ($id) {
                // a person who touched the page certainly ran the script too
                PageView::where('id', $id)->update($data['type'] === 'human' ? ['interacted' => true, 'js_ok' => true] : ['js_ok' => true]);
            }
        } catch (\Throwable) {
            // analytics must never break anything
        }

        return response()->noContent();
    }

    public function click(Request $request)
    {
        try {
            if (preg_match('/bot|crawl|spider|headless/i', (string) $request->userAgent()) || auth()->check()) {
                return response()->noContent();
            }
            $data = $request->validate([
                'kind' => 'required|in:share,outbound,contact,download',
                'label' => 'required|string|max:150',
                'target' => 'nullable|string|max:400',
                'path' => 'nullable|string|max:255',
            ]);
            DB::table('link_clicks')->insert($data + ['created_at' => now()]);
        } catch (\Throwable) {
            // analytics must never break anything
        }

        return response()->noContent();
    }
}
