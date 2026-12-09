<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    private const MAX_EXPORT_ROWS = 5000;

    /** dompdf merender seluruh tabel di memori, jadi PDF dibatasi lebih ketat. */
    private const MAX_PDF_ROWS = 1500;

    public function index(Request $request)
    {
        abort_unless(auth()->user()->isInternal(), 403);

        $filters = $this->filters($request);
        $result = $this->result($filters, true);

        return view('admin.reports.index', array_merge($filters, $result, [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
        ]));
    }

    public function csv(Request $request)
    {
        abort_unless(auth()->user()->isInternal(), 403);

        $filters = $this->filters($request);
        $result = $this->result($filters, false);
        $columns = $this->columns($filters['type']);
        $rows = $this->rows($filters['type'], $result['rows']);

        $filename = 'laporan-'.$filters['type'].'-'.Carbon::now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($columns, $rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request)
    {
        abort_unless(auth()->user()->isInternal(), 403);

        $filters = $this->filters($request);
        $result = $this->result($filters, false);
        $total = (int) ($result['summary']['total'] ?? $result['rows']->count());

        $pdf = Pdf::loadView('admin.reports.pdf', [
            'type' => $filters['type'],
            'columns' => $this->columns($filters['type']),
            'rows' => $this->rows($filters['type'], $result['rows']->take(self::MAX_PDF_ROWS)),
            'summary' => $result['summary'],
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'generatedAt' => Carbon::now('Asia/Jakarta')->translatedFormat('d F Y H:i').' WIB',
            'truncated' => $total > self::MAX_PDF_ROWS,
            'shown' => min($total, self::MAX_PDF_ROWS),
            'total' => $total,
        ])->setPaper('a4', 'landscape');

        $canvas = $pdf->getDomPDF()->getCanvas();
        $font = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $canvas->page_text(34, 568, $filters['type'] === 'articles' ? 'Laporan Artikel' : 'Laporan Pengguna', $font, 8, [0.45, 0.45, 0.45]);
        $canvas->page_text(720, 568, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $font, 8, [0.45, 0.45, 0.45]);

        $filename = 'laporan-'.$filters['type'].'-'.Carbon::now()->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    public function print(Request $request)
    {
        abort_unless(auth()->user()->isInternal(), 403);

        $filters = $this->filters($request);
        $result = $this->result($filters, false);

        return view('admin.reports.print', array_merge($filters, $result, [
            'columns' => $this->columns($filters['type']),
            'rows' => $this->rows($filters['type'], $result['rows']),
        ]));
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'type' => 'nullable|in:articles,users',
            'rentang' => 'nullable|in:today,7d,30d,90d,1y,all',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d',
            'status' => 'nullable|in:draft,review,published,archived',
            'user_id' => 'nullable|integer|exists:users,id',
            'account_type' => 'nullable|in:internal,external',
            'q' => 'nullable|string|max:120',
        ]);

        $filters['type'] = $filters['type'] ?? 'articles';
        $filters['rentang'] = $filters['rentang'] ?? '';

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if ($filters['rentang'] !== '') {
            $today = Carbon::today();
            [$dateFrom, $dateTo] = match ($filters['rentang']) {
                'today' => [$today->toDateString(), $today->toDateString()],
                '7d' => [$today->copy()->subDays(6)->toDateString(), $today->toDateString()],
                '30d' => [$today->copy()->subDays(29)->toDateString(), $today->toDateString()],
                '90d' => [$today->copy()->subDays(89)->toDateString(), $today->toDateString()],
                '1y' => [$today->copy()->subYear()->addDay()->toDateString(), $today->toDateString()],
                'all' => [null, null],
                default => [$dateFrom, $dateTo],
            };
        }

        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }
        $filters['date_from'] = $dateFrom;
        $filters['date_to'] = $dateTo;

        return $filters;
    }

    private function result(array $filters, bool $paginate): array
    {
        return $filters['type'] === 'articles'
            ? $this->articleResult($filters, $paginate)
            : $this->userResult($filters, $paginate);
    }

    private function articleResult(array $filters, bool $paginate): array
    {
        $query = Article::with(['channel', 'author', 'owner'])
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('owner_id', $id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($group) => $group
                ->where('title', 'like', '%'.$term.'%')
                ->orWhere('slug', 'like', '%'.$term.'%')));

        $summary = [
            'total' => (clone $query)->count(),
            'published' => (clone $query)->where('status', 'published')->count(),
            'review' => (clone $query)->where('status', 'review')->count(),
            'draft' => (clone $query)->where('status', 'draft')->count(),
        ];

        $query->latest('created_at');

        return [
            'rows' => $paginate
                ? $query->paginate(20)->withQueryString()
                : (clone $query)->limit(self::MAX_EXPORT_ROWS)->get(),
            'summary' => $summary,
        ];
    }

    private function userResult(array $filters, bool $paginate): array
    {
        $query = User::query()
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['account_type'] ?? null, fn ($q, $type) => $q->where('account_type', $type))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($group) => $group
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('email', 'like', '%'.$term.'%')))
            ->withCount('articles');

        $summary = [
            'total' => (clone $query)->count(),
            'internal' => (clone $query)->where('account_type', User::ACCOUNT_INTERNAL)->count(),
            'external' => (clone $query)->where('account_type', User::ACCOUNT_EXTERNAL)->count(),
            'active' => (clone $query)->where('is_active', true)->count(),
        ];

        $query->latest('created_at');

        return [
            'rows' => $paginate
                ? $query->paginate(20)->withQueryString()
                : (clone $query)->limit(self::MAX_EXPORT_ROWS)->get(),
            'summary' => $summary,
        ];
    }

    private function columns(string $type): array
    {
        return $type === 'articles'
            ? ['Tanggal', 'Judul', 'Kategori', 'Penulis', 'Pemilik', 'Status', 'Diterbitkan', 'Dilihat']
            : ['Tanggal', 'Nama', 'Email', 'Peran', 'Tipe Akun', 'Organisasi', 'Status', 'Jumlah Artikel', 'Login Terakhir'];
    }

    private function rows(string $type, $rows): array
    {
        if ($type === 'articles') {
            return collect($rows)->map(fn (Article $article) => [
                $article->created_at?->format('Y-m-d H:i') ?: '-',
                $article->title,
                $article->channel?->name ?: '-',
                $article->author?->name ?: '-',
                $article->owner?->name ?: '-',
                $article->status,
                $article->published_at?->format('Y-m-d H:i') ?: '-',
                (string) $article->views_total,
            ])->all();
        }

        return collect($rows)->map(fn (User $user) => [
            $user->created_at?->format('Y-m-d H:i') ?: '-',
            $user->name,
            $user->email,
            $user->displayRole(),
            $user->isExternal() ? 'Eksternal' : 'Internal',
            $user->organization_name ?: '-',
            $user->is_active ? 'Aktif' : 'Nonaktif',
            (string) ($user->articles_count ?? 0),
            $user->last_login_at?->format('Y-m-d H:i') ?: '-',
        ])->all();
    }
}
