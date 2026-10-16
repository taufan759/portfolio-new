<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsItem;
use App\Models\PageView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $stats = [];
        foreach (config('admin') as $key => $def) {
            $stats[$key] = ['label' => $def['label'], 'count' => $def['model']::count()];
        }
        $stats['news'] = ['label' => 'News headlines', 'count' => NewsItem::count()];

        return view('admin.dashboard', ['stats' => $stats, 'traffic' => $this->traffic($request->query('v') === 'human')]);
    }

    /** Visit figures. "Visitors" are unique per day (a returning visitor counts once for each day). */
    private function traffic(bool $onlyHuman = false): array
    {
        // every figure can be limited to visits where the visitor really touched the page
        $views = fn () => PageView::query()->when($onlyHuman, fn ($q) => $q->where('interacted', true));

        $since = fn (int $days) => now()->subDays($days - 1)->startOfDay();

        $count = function (int $days) use ($since, $views) {
            $from = $since($days);

            return [
                'views' => $views()->where('created_at', '>=', $from)->count(),
                'visitors' => (int) DB::table(
                    $views()->where('created_at', '>=', $from)->selectRaw('distinct visitor, date(created_at) as d')
                )->count(),
            ];
        };

        $perDay = $views()->where('created_at', '>=', $since(14))
            ->selectRaw('date(created_at) as d, count(distinct visitor) as visitors')
            ->groupBy('d')->pluck('visitors', 'd');

        $days = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $days[] = ['date' => $d, 'visitors' => (int) ($perDay[$d] ?? 0)];
        }

        $month = fn () => $views()->where('created_at', '>=', $since(30));

        // robot check, only on visits measured after the check was installed (js_ok is NULL before)
        $measured = fn () => PageView::whereNotNull('js_ok');
        $quality = [
            'measured' => $measured()->count(),
            'human' => $measured()->where('interacted', true)->count(),
            'browserOnly' => $measured()->where('js_ok', true)->where('interacted', false)->count(),
            'noScript' => $measured()->where('js_ok', false)->count(),
            'noLang' => $measured()->where('has_lang', false)->count(),
            'unmeasured' => PageView::whereNull('js_ok')->count(),
            'since' => PageView::whereNotNull('js_ok')->min('created_at'),
            'suspectAgents' => $measured()->where('js_ok', false)->whereNotNull('agent')->selectRaw('agent as name, count(*) as c')->groupBy('agent')->orderByDesc('c')->limit(6)->get(),
            'suspectCountries' => $measured()->where('js_ok', false)->whereNotNull('country')->selectRaw('country as name, count(*) as c')->groupBy('country')->orderByDesc('c')->limit(5)->get(),
        ];
        $top = fn (string $col) => $month()->whereNotNull($col)->selectRaw("$col as name, count(*) as c")->groupBy($col)->orderByDesc('c')->limit(8)->get();
        $clicks = DB::table('link_clicks')->where('created_at', '>=', $since(30))
            ->selectRaw('kind, label, count(*) as c')->groupBy('kind', 'label')->orderByDesc('c')->limit(10)->get();

        return [
            'onlyHuman' => $onlyHuman,
            'quality' => $quality,
            'sources' => $top('source'), 'countries' => $top('country'), 'devices' => $top('device'),
            'browsers' => $top('browser'), 'systems' => $top('os'), 'clicks' => $clicks,
            'today' => $count(1), 'week' => $count(7), 'month' => $count(30),
            'total' => $views()->count(),
            'days' => $days,
            'pages' => $month()->selectRaw('path, count(*) as c')->groupBy('path')->orderByDesc('c')->limit(8)->get(),
            'referrers' => $month()->whereNotNull('referrer')->selectRaw('referrer, count(*) as c')->groupBy('referrer')->orderByDesc('c')->limit(6)->get(),
            'locales' => $month()->whereNotNull('locale')->selectRaw('locale, count(*) as c')->groupBy('locale')->pluck('c', 'locale'),
        ];
    }

    public function fetchNews()
    {
        Artisan::call('news:fetch');

        return back()->with('status', trim(Artisan::output()));
    }
}
