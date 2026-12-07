<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Tells Bing, Yandex, Naver and Seznam (and through Bing, ChatGPT Search and Copilot) that pages changed. Pattern from the Lunaray site. */
class IndexNow
{
    public static function ping(array $urls): void
    {
        $key = config('seo.indexnow_key');
        $host = config('seo.primary_host');
        if (! $key || ! $host || ! app()->environment('production') || ! $urls) {
            return;
        }

        // Runs after the admin's response is sent, so a slow or down endpoint never blocks saving.
        dispatch(function () use ($urls, $key, $host) {
            try {
                Http::timeout(5)->post('https://api.indexnow.org/indexnow', [
                    'host' => $host,
                    'key' => $key,
                    'keyLocation' => "https://{$host}/indexnow.txt",
                    'urlList' => array_values($urls),
                ]);
            } catch (\Throwable $e) {
                Log::warning('IndexNow ping failed: '.$e->getMessage());
            }
        })->afterResponse();
    }
}
