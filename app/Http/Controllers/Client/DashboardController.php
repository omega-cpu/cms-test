<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ClientPage;
use App\Models\PageView;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $userId = $request->user()->id;
        $pageIds = ClientPage::where('user_id', $userId)->pluck('id');

        $daily = PageView::select(DB::raw('date(created_at) as day'), DB::raw('count(*) as views'))
            ->whereIn('client_page_id', $pageIds)
            ->where('created_at', '>=', now()->subDays(30))
            ->groupBy(DB::raw('date(created_at)'))
            ->orderBy('day')
            ->get();

        $weekly = PageView::select(DB::raw("strftime('%Y-%W', created_at) as week"), DB::raw('count(*) as views'))
            ->whereIn('client_page_id', $pageIds)
            ->where('created_at', '>=', now()->subWeeks(12))
            ->groupBy(DB::raw("strftime('%Y-%W', created_at)"))
            ->orderBy('week')
            ->get();

        $monthly = PageView::select(DB::raw("strftime('%Y-%m', created_at) as month"), DB::raw('count(*) as views'))
            ->whereIn('client_page_id', $pageIds)
            ->where('created_at', '>=', now()->subMonths(12))
            ->groupBy(DB::raw("strftime('%Y-%m', created_at)"))
            ->orderBy('month')
            ->get();

        $uniqueVisitors = PageView::whereIn('client_page_id', $pageIds)
            ->distinct('visitor_hash')
            ->count('visitor_hash');

        $totalViews = PageView::whereIn('client_page_id', $pageIds)->count();

        return response()->json([
            'daily' => $daily,
            'weekly' => $weekly,
            'monthly' => $monthly,
            'uniqueVisitors' => $uniqueVisitors,
            'returningVisitors' => max($totalViews - $uniqueVisitors, 0),
            'totalViews' => $totalViews,
        ]);
    }

    public function exportCsv(Request $request)
    {
        $userId = $request->user()->id;
        $pageIds = ClientPage::where('user_id', $userId)->pluck('id');
        $rows = PageView::whereIn('client_page_id', $pageIds)
            ->orderBy('created_at', 'desc')
            ->get(['client_page_id','ip','user_agent','visitor_hash','session_id','referer','created_at']);

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="analytics.csv"',
        ];

        $callback = function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['client_page_id','ip','user_agent','visitor_hash','session_id','referer','created_at']);
            foreach ($rows as $r) {
                fputcsv($out, $r->toArray());
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
