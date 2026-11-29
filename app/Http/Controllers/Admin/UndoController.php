<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\Article;
use App\Models\BreakingNews;
use App\Models\UndoBatch;
use App\Models\User;
use App\Models\Video;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class UndoController extends Controller
{
    private const MODULES = [
        'article' => ['label' => 'artikel', 'model' => Article::class, 'subject' => 'article'],
        'breaking_news' => ['label' => 'Breaking News', 'model' => BreakingNews::class, 'subject' => 'breaking_news'],
        'video' => ['label' => 'video', 'model' => Video::class, 'subject' => 'video'],
        'ad' => ['label' => 'iklan', 'model' => Ad::class, 'subject' => 'ad'],
        'user' => ['label' => 'pengguna', 'model' => User::class, 'subject' => 'user'],
    ];

    public function __construct(private ActivityLogger $activity)
    {
    }

    public function restore(Request $request, string $token)
    {
        $batch = UndoBatch::where('token', $token)->firstOrFail();
        $config = self::MODULES[$batch->module] ?? abort(404);
        $user = $request->user();
        $this->authorizeBatch($user, $batch->module, $batch->ids);

        $modelClass = $config['model'];
        $items = $modelClass::onlyTrashed()->whereIn('id', $batch->ids)->get();

        if ($batch->module === 'breaking_news' && $items->isNotEmpty()) {
            $this->restoreBreakingOrder($items, $batch->snapshot['orders'] ?? []);
        }

        $items->each(fn ($item) => $item->restore());

        if ($batch->module === 'breaking_news') {
            $this->compactBreakingOrders();
        }

        $count = $items->count();
        $batch->delete();

        $log = $this->activity->log('undo_restored', $count.' '.$config['label'].' dipulihkan dari sampah.', [
            'subject_type' => $config['subject'],
            'subject_label' => ucfirst($config['label']),
            'new_values' => ['Jumlah dipulihkan' => $count],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'restored', [
            'message' => $count.' '.$config['label'].' berhasil dipulihkan.',
            'undo_label' => 'Pulihkan '.$config['label'],
        ]));
    }

    private function authorizeBatch(User $user, string $module, array $ids): void
    {
        if ($module === 'article') {
            abort_unless($user->canDeleteArticles() || $user->isAuthor(), 403);
            if (! $user->canDeleteArticles()) {
                $owned = Article::onlyTrashed()->whereIn('id', $ids)->where('owner_id', $user->id)->count();
                abort_unless($owned === count($ids), 403);
            }

            return;
        }

        if ($module === 'user') {
            abort_unless($user->isAdmin(), 403);

            return;
        }

        if ($module === 'breaking_news') {
            abort_unless($user->canManageBreakingNews(), 403);

            return;
        }

        abort_unless($user->canManageGlobalContent(), 403);
    }

    /** Geser item aktif agar posisi awal item yang dipulihkan tidak bertabrakan. */
    private function restoreBreakingOrder($items, array $orders): void
    {
        $positions = $items->map(fn ($item) => (int) ($orders[$item->id] ?? $item->sort_order))->filter()->values()->all();
        if ($positions === []) {
            return;
        }

        BreakingNews::where('sort_order', '>=', min($positions))->increment('sort_order', $items->count());

        foreach ($items as $item) {
            $item->sort_order = (int) ($orders[$item->id] ?? $item->sort_order);
            $item->save();
        }
    }

    private function compactBreakingOrders(): void
    {
        BreakingNews::ordered()->get()->each(fn (BreakingNews $item, int $index) => $item->update(['sort_order' => $index + 1]));
    }
}
