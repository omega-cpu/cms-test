<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\ClientPage;
use App\Models\Theme;
use App\Models\PageView;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function summary()
    {
        return response()->json([
            'users' => User::count(),
            'pages' => ClientPage::count(),
            'themes' => Theme::count(),
        ]);
    }

    public function storeTheme(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'key' => ['nullable', 'string', 'max:100', 'unique:themes,key'],
            'primary_color' => ['required', 'string', 'max:20'],
            'secondary_color' => ['required', 'string', 'max:20'],
            'background_color' => ['required', 'string', 'max:20'],
            'text_color' => ['required', 'string', 'max:20'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        if (empty($data['key'])) {
            $data['key'] = Str::slug($data['name']);
        }

        $data['is_default'] = $request->boolean('is_default');

        $theme = Theme::create($data);

        if ($theme->is_default) {
            Theme::where('id', '!=', $theme->id)->update(['is_default' => false]);
        }

        return response()->json($theme, 201);
    }

    public function clients()
    {
        $clients = User::where('role', 'client')
            ->withCount('pages')
            ->with(['pages' => function ($query) {
                $query->select('id', 'user_id')->where('is_published', true);
            }])
            ->get()
            ->map(function ($client) {
                return [
                    'id' => $client->id,
                    'name' => $client->name,
                    'email' => $client->email,
                    'pages_count' => $client->pages_count,
                    'published_pages' => $client->pages->count(),
                ];
            });

        return response()->json($clients);
    }

    public function pages(Request $request)
    {
        $query = ClientPage::with('user:id,name,email')
            ->withCount('views')
            ->orderByDesc('created_at');

        if ($request->filled('client_id')) {
            $query->where('user_id', $request->integer('client_id'));
        }

        $pages = $query->get()->map(function ($page) {
            return [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'client_id' => $page->user_id,
                'client' => $page->user?->name,
                'client_email' => $page->user?->email,
                'total_views' => $page->views_count,
                'created_at' => $page->created_at,
                'is_published' => $page->is_published,
                'preview_token' => $page->preview_token,
            ];
        });

        return response()->json($pages);
    }

    public function publishPage(Request $request, ClientPage $clientPage)
    {
        $data = $request->validate([
            'is_published' => ['required', 'boolean'],
        ]);

        $clientPage->is_published = $data['is_published'];
        $clientPage->published_at = $data['is_published'] ? now() : null;
        if (!$clientPage->preview_token) {
            $clientPage->preview_token = Str::random(40);
        }
        $clientPage->save();

        return response()->json($clientPage->only(['id', 'is_published', 'published_at']));
    }

    public function stats()
    {
        $daily = PageView::select(DB::raw('date(created_at) as day'), DB::raw('count(*) as views'))
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy(DB::raw('date(created_at)'))
            ->orderBy('day')
            ->get();

        $weekly = PageView::select(DB::raw("strftime('%Y-%W', created_at) as week"), DB::raw('count(*) as views'))
            ->where('created_at', '>=', now()->subWeeks(12))
            ->groupBy(DB::raw("strftime('%Y-%W', created_at)"))
            ->orderBy('week')
            ->get();

        $monthly = PageView::select(DB::raw("strftime('%Y-%m', created_at) as month"), DB::raw('count(*) as views'))
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy(DB::raw("strftime('%Y-%m', created_at)"))
            ->orderBy('month')
            ->get();

        $uniqueVisitors = PageView::distinct('visitor_hash')->count('visitor_hash');
        $totalViews = PageView::count();

        return response()->json([
            'daily' => $daily,
            'weekly' => $weekly,
            'monthly' => $monthly,
            'uniqueVisitors' => $uniqueVisitors,
            'returningVisitors' => max($totalViews - $uniqueVisitors, 0),
            'totalViews' => $totalViews,
        ]);
    }

    public function exportCsv()
    {
        $rows = PageView::with(['page:id,title,slug', 'page.user:id,name,email'])
            ->orderBy('created_at', 'desc')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="admin-analytics.csv"',
        ];

        $callback = function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['page_id', 'page_title', 'page_slug', 'client_name', 'client_email', 'ip', 'visitor_hash', 'session_id', 'referer', 'created_at']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->page?->id,
                    $row->page?->title,
                    $row->page?->slug,
                    $row->page?->user?->name,
                    $row->page?->user?->email,
                    $row->ip,
                    $row->visitor_hash,
                    $row->session_id,
                    $row->referer,
                    $row->created_at,
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
