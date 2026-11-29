<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Ad;
use App\Models\Article;
use App\Models\BreakingNews;
use App\Models\Notification;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCategory;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = request()->user();

        $articleQuery = Article::query()->visibleTo($user);
        $articleCounts = (clone $articleQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $articleStatusCounts = collect(['draft', 'review', 'published', 'archived'])
            ->mapWithKeys(fn (string $status) => [$status => (int) ($articleCounts[$status] ?? 0)]);

        $canManageBreaking = $user->canManageBreakingNews();
        $canManageContent = $user->canManageGlobalContent();
        $isAdmin = $user->isAdmin();

        $breakingCount = $canManageBreaking ? BreakingNews::count() : null;
        $breakingNews = $canManageBreaking ? BreakingNews::latest()->take(5)->get() : collect();

        $videoCategories = collect();
        $videoTotal = null;
        $videos = collect();
        if ($canManageContent) {
            $videoCategories = VideoCategory::query()
                ->withCount('videos')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
            $videoTotal = (int) $videoCategories->sum('videos_count');
            $videos = Video::query()->with('category')->latest()->take(5)->get();
        }

        $adStats = null;
        $adSlots = collect();
        $ads = collect();
        if ($canManageContent) {
            $row = Ad::query()
                ->selectRaw('COUNT(*) as total, COALESCE(SUM(is_active), 0) as active, COALESCE(SUM(impressions), 0) as impressions, COALESCE(SUM(clicks), 0) as clicks')
                ->first();
            $adStats = [
                'total' => (int) $row->total,
                'active' => (int) $row->active,
                'impressions' => (int) $row->impressions,
                'clicks' => (int) $row->clicks,
            ];
            $adSlots = Ad::query()
                ->selectRaw('slot, COUNT(*) as total, COALESCE(SUM(is_active), 0) as active, COALESCE(SUM(impressions), 0) as impressions, COALESCE(SUM(clicks), 0) as clicks')
                ->groupBy('slot')
                ->orderByDesc('total')
                ->get();
            $ads = Ad::query()->latest()->take(5)->get();
        }

        $userStats = null;
        if ($isAdmin) {
            $row = User::query()
                ->selectRaw("COUNT(*) as total, COALESCE(SUM(CASE WHEN account_type = 'external' THEN 1 ELSE 0 END), 0) as external, COALESCE(SUM(is_active), 0) as active")
                ->first();
            $userStats = [
                'total' => (int) $row->total,
                'external' => (int) $row->external,
                'internal' => (int) $row->total - (int) $row->external,
                'active' => (int) $row->active,
            ];
        }

        // Admin melihat seluruh aktivitas; akun lain hanya aktivitas miliknya.
        $activityQuery = ActivityLog::query();
        if (! $isAdmin) {
            $activityQuery->where('user_id', $user->id);
        }

        $start = now()->startOfDay()->subDays(6);
        $end = now()->endOfDay();
        $activityWindow = (clone $activityQuery)->whereBetween('created_at', [$start, $end]);
        $dateExpression = $activityWindow->getConnection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m-%d', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m-%d')";
        $activityCounts = (clone $activityWindow)
            ->selectRaw($dateExpression.' as day, COUNT(*) as total')
            ->groupByRaw($dateExpression)
            ->orderBy('day')
            ->pluck('total', 'day');
        $activitySeries = collect(range(0, 6))->map(function (int $offset) use ($start, $activityCounts) {
            $date = $start->copy()->addDays($offset);

            return [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('D'),
                'total' => (int) ($activityCounts[$date->toDateString()] ?? 0),
            ];
        });
        $activityRecent = (clone $activityQuery)
            ->latest()
            ->take(5)
            ->get(['id', 'action', 'description', 'actor_name', 'actor_role', 'subject_label', 'created_at']);

        $notificationQuery = Notification::visibleTo($user);
        $unreadCount = (clone $notificationQuery)->unread()->count();
        $notifications = (clone $notificationQuery)->with('activity')->latest()->take(5)->get();

        return view('admin.dashboard', [
            // Kompatibel dengan kartu artikel yang sudah ada.
            'drafts' => $articleStatusCounts['draft'],
            'reviews' => $articleStatusCounts['review'],
            'published' => $articleStatusCounts['published'],
            'total' => $articleStatusCounts->sum(),
            'recent' => (clone $articleQuery)->with(['channel', 'author'])->latest('updated_at')->take(5)->get(),
            'notifications' => $notifications,

            'articleStatusCounts' => $articleStatusCounts,
            'articleTotal' => $articleStatusCounts->sum(),
            'canManageBreaking' => $canManageBreaking,
            'breakingCount' => $breakingCount,
            'breakingNews' => $breakingNews,
            'canManageContent' => $canManageContent,
            'videoTotal' => $videoTotal,
            'videoCategories' => $videoCategories,
            'videos' => $videos,
            'adStats' => $adStats,
            'adSlots' => $adSlots,
            'ads' => $ads,
            'isAdmin' => $isAdmin,
            'userStats' => $userStats,
            'activitySeries' => $activitySeries,
            'activityRecent' => $activityRecent,
            'unreadCount' => $unreadCount,
        ]);
    }
}
