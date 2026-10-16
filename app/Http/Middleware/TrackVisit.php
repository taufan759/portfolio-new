<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Counts public page views for the admin dashboard. Stores no IP address and sets no cookie:
 * a visitor is a hash of IP + browser + date + app key, so it cannot be traced back or followed across days.
 * Bots, prefetches, the admin and failed requests are ignored. The insert runs after the response is sent.
 */
class TrackVisit
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|lighthouse|pagespeed|headless|python|curl|wget|http|monitor|uptime|facebookexternalhit|embedly|whatsapp|telegram/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $request->ajax() || $response->getStatusCode() !== 200) {
            return $response;
        }

        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::BOTS, $agent) || $request->headers->get('Purpose') === 'prefetch') {
            return $response;
        }

        $path = '/'.ltrim($request->path(), '/');
        $visitor = self::visitorHash($request);
        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) ?: null;
        $referrer = $referrer && $referrer !== $request->getHost() ? substr($referrer, 0, 120) : null;
        $locale = in_array($request->segment(1), ['id', 'en'], true) ? $request->segment(1) : null;

        [$device, $browser, $os] = self::parseAgent($agent);
        $source = self::source((string) $request->headers->get('referer'), $request->getHost(), $request->query('utm_source'));
        $country = self::country($request);
        $hasLang = $request->headers->has('Accept-Language');

        app()->terminating(function () use ($path, $locale, $visitor, $referrer, $source, $country, $device, $browser, $os, $hasLang, $agent) {
            try {
                PageView::create([
                    'path' => substr($path, 0, 255), 'locale' => $locale, 'visitor' => $visitor, 'referrer' => $referrer,
                    'source' => $source, 'country' => $country, 'device' => $device, 'browser' => $browser, 'os' => $os,
                    // robot check: false until the page's own script reports back (see TrackController)
                    'js_ok' => false, 'interacted' => false, 'has_lang' => $hasLang, 'agent' => mb_substr($agent, 0, 255),
                ]);
            } catch (\Throwable) {
                // Analytics must never break a page.
            }
        });

        return $response;
    }

    /** The same anonymous daily id for a page view and for the script reports that follow it. */
    public static function visitorHash(Request $request): string
    {
        return hash('sha256', $request->ip().'|'.(string) $request->userAgent().'|'.now()->toDateString().'|'.config('app.key'));
    }

    /** Country name when the host passes it (Cloudflare sends CF-IPCountry); otherwise unknown. */
    public static function country(Request $request): ?string
    {
        $code = strtoupper((string) ($request->header('CF-IPCountry') ?: $request->header('X-Country-Code') ?: $request->header('X-Geo-Country')));
        if (strlen($code) !== 2 || $code === 'XX') {
            return null;
        }
        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-'.$code, 'en');
            if ($name && $name !== $code) {
                return $name;
            }
        }

        return $code;
    }

    /** @return array{0:string,1:string,2:string} device, browser, system */
    public static function parseAgent(string $ua): array
    {
        $device = preg_match('/iPad|Tablet/i', $ua) ? 'Tablet' : (preg_match('/Mobi|Android|iPhone/i', $ua) ? 'Phone' : 'Computer');
        $browser = match (true) {
            (bool) preg_match('/Edg\//', $ua) => 'Edge',
            (bool) preg_match('/OPR\/|Opera/', $ua) => 'Opera',
            (bool) preg_match('/SamsungBrowser/', $ua) => 'Samsung Internet',
            (bool) preg_match('/Firefox\//', $ua) => 'Firefox',
            (bool) preg_match('/Chrome\/|CriOS/', $ua) => 'Chrome',
            (bool) preg_match('/Safari\//', $ua) => 'Safari',
            default => 'Other',
        };
        $os = match (true) {
            (bool) preg_match('/Windows/', $ua) => 'Windows',
            (bool) preg_match('/Android/', $ua) => 'Android',
            (bool) preg_match('/iPhone|iPad|iPod/', $ua) => 'iOS',
            (bool) preg_match('/Mac OS X/', $ua) => 'macOS',
            (bool) preg_match('/Linux/', $ua) => 'Linux',
            default => 'Other',
        };

        return [$device, $browser, $os];
    }

    /** A friendly name for where the visit came from. */
    public static function source(string $referer, string $ownHost, ?string $utm = null): string
    {
        $host = $referer !== '' ? strtolower((string) parse_url($referer, PHP_URL_HOST)) : '';
        $host = preg_replace('/^(www|m|l|lm)\./', '', $host);
        $own = preg_replace('/^www\./', '', strtolower($ownHost));
        $probe = $host ?: strtolower((string) $utm);
        if ($probe === '') {
            return 'Direct';
        }
        if ($host === $own) {
            return 'Same site';
        }
        $map = [
            'Google' => 'google.', 'Bing' => 'bing.', 'DuckDuckGo' => 'duckduckgo', 'Yahoo' => 'yahoo.',
            'Instagram' => 'instagram', 'Facebook' => 'facebook|fb.com|fb.me', 'X (Twitter)' => 'twitter|t.co|x.com',
            'Threads' => 'threads.', 'WhatsApp' => 'whatsapp|wa.me', 'LinkedIn' => 'linkedin|lnkd.in',
            'YouTube' => 'youtube|youtu.be', 'TikTok' => 'tiktok', 'GitHub' => 'github', 'ChatGPT' => 'chatgpt|openai',
            'Perplexity' => 'perplexity', 'Telegram' => 't.me|telegram',
        ];
        foreach ($map as $name => $needles) {
            foreach (explode('|', $needles) as $n) {
                if (str_contains($probe, $n)) {
                    return $name;
                }
            }
        }

        return 'Other site';
    }
}
