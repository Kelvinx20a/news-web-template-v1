<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Services\ActivityLogger;
use App\Services\UndoManager;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdController extends Controller
{
    public function __construct(
        private ActivityLogger $activity,
        private UndoManager $undo,
    ) {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $filterSlot = (string) $request->input('slot', '');
        $filterStatus = (string) $request->input('status', '');

        $query = Ad::query()
            ->when($q !== '', fn ($builder) => $builder->where(function ($builder) use ($q) {
                $builder->where('name', 'like', '%'.$q.'%')
                    ->orWhere('target_url', 'like', '%'.$q.'%');
            }))
            ->when($filterSlot !== '', fn ($builder) => $builder->where('slot', $filterSlot))
            ->when($filterStatus === 'active', fn ($builder) => $builder->where('is_active', true))
            ->when($filterStatus === 'inactive', fn ($builder) => $builder->where('is_active', false));

        $ads = $query->ordered()->paginate(15)->withQueryString();
        $initialEdit = $request->filled('edit') ? Ad::find((int) $request->input('edit')) : null;

        // Modal iklan perlu tahu kenapa submit terakhir gagal, supaya tidak terlihat "tidak terjadi apa-apa".
        $oldId = old('id');
        $oldImage = $oldId ? (string) (Ad::find($oldId)?->image_url ?? '') : '';

        return view('admin.ads.index', [
            'ads' => $ads,
            'slots' => Ad::PUBLIC_SLOTS,
            'sizes' => Ad::DEFAULT_SIZES,
            'oldAd' => [
                'id' => $oldId,
                'name' => old('name', ''),
                'slot' => old('slot', ''),
                'target_url' => old('target_url', ''),
                'starts_at' => old('starts_at', ''),
                'ends_at' => old('ends_at', ''),
                'sort_order' => old('sort_order', 0),
                'is_active' => (bool) old('is_active', false),
                'image_preview' => $oldImage,
            ],
            'adPayload' => $ads->getCollection()->map(fn (Ad $ad) => [
                'id' => $ad->id,
                'name' => $ad->name,
                'slot' => $ad->slot,
                'image_url' => $ad->image_url,
                'target_url' => $ad->target_url,
                'width' => $ad->width,
                'height' => $ad->height,
                'starts_at' => $ad->starts_at?->format('Y-m-d\TH:i') ?? '',
                'ends_at' => $ad->ends_at?->format('Y-m-d\TH:i') ?? '',
                'sort_order' => $ad->sort_order,
                'is_active' => (bool) $ad->is_active,
            ])->values()->all(),
            'initialEdit' => $initialEdit ? [
                'id' => $initialEdit->id, 'name' => $initialEdit->name, 'slot' => $initialEdit->slot,
                'image_url' => $initialEdit->image_url, 'target_url' => $initialEdit->target_url,
                'width' => $initialEdit->width, 'height' => $initialEdit->height,
                'starts_at' => $initialEdit->starts_at?->format('Y-m-d\\TH:i') ?? '',
                'ends_at' => $initialEdit->ends_at?->format('Y-m-d\\TH:i') ?? '',
                'sort_order' => $initialEdit->sort_order, 'is_active' => (bool) $initialEdit->is_active,
            ] : null,
            'q' => $q,
            'filterSlot' => $filterSlot,
            'filterStatus' => $filterStatus,
            'ids' => $ads->pluck('id')->all(),
            'total' => Ad::count(),
            'stats' => [
                'total' => Ad::count(),
                'active' => Ad::where('is_active', true)->count(),
                'impressions' => (int) Ad::sum('impressions'),
                'clicks' => (int) Ad::sum('clicks'),
            ],
            'slotSummaries' => collect(Ad::PUBLIC_SLOTS)->map(function (string $slot) {
                $size = Ad::DEFAULT_SIZES[$slot] ?? [0, 0];
                $base = Ad::where('slot', $slot);

                return [
                    'slot' => $slot,
                    'label' => ucfirst($slot),
                    'size' => $size[0].'×'.$size[1],
                    'ratio' => $slot === 'halfpage' ? '1:2' : ($slot === 'rectangle' ? '6:5' : '6:1'),
                    'total' => (clone $base)->count(),
                    'active' => (clone $base)->where('is_active', true)->count(),
                ];
            })->all(),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()?->canManageGlobalContent(), 403);
        return redirect()->route('admin.ads.index', ['create' => 1]);
    }

    public function store(Request $request)
    {
        $data = $this->validateAd($request, true);
        $data['image_path'] = $this->storeImage($request);
        $data['created_by'] = $request->user()->id;
        $ad = Ad::create($data);

        $log = $this->log('ad_created', 'Iklan "'.$ad->name.'" ditambahkan pada slot '.$ad->slot.'.', $ad, [], [
            'Gambar' => $ad->image_path,
        ]);

        return redirect()->route('admin.ads.index')
            ->with('toast', $this->activity->toast($log, 'created', [
                'message' => 'Iklan "'.$ad->name.'" siap tayang di slot '.$ad->slot.'.',
            ]));
    }

    public function edit(Request $request, Ad $ad)
    {
        abort_unless($request->user()?->canManageGlobalContent(), 403);
        return redirect()->route('admin.ads.index', ['edit' => $ad->id]);
    }

    public function update(Request $request, Ad $ad)
    {
        $data = $this->validateAd($request, false);
        $old = $this->adValues($ad);
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeImage($request);
        }
        $ad->update($data);
        $ad->refresh();
        $changes = $this->activity->changedFields($old, $this->adValues($ad));

        $log = $this->log('ad_updated', $this->activity->describe($changes, 'Iklan "'.$ad->name.'" diperbarui'), $ad, $old, [], ['changed_fields' => $changes]);

        return redirect()->route('admin.ads.index')
            ->with('toast', $this->activity->toast($log, 'updated', [
                'message' => 'Perubahan iklan "'.$ad->name.'" tersimpan.',
            ]));
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:ads,id'],
        ]);
        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $names = Ad::whereIn('id', $ids)->pluck('name')->all();

        Ad::whereIn('id', $ids)->delete();
        $token = $this->undo->batch('ad', $ids, ['names' => $names]);

        $log = $this->activity->log('ad_bulk_deleted', count($ids).' iklan dipindahkan ke sampah.', [
            'subject_type' => 'ad',
            'subject_label' => 'Iklan',
            'old_values' => ['Iklan' => implode(', ', $names)],
            'new_values' => ['Jumlah di sampah' => count($ids)],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => count($ids).' iklan dipindahkan ke sampah.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan '.count($ids).' iklan',
        ]));
    }

    public function clear()
    {
        $ids = Ad::pluck('id')->all();
        $names = Ad::pluck('name')->all();
        if ($ids !== []) {
            Ad::query()->delete();
        }
        $token = $ids !== [] ? $this->undo->batch('ad', $ids, ['names' => $names]) : null;

        $log = $this->activity->log('ad_bulk_deleted', count($ids).' iklan dikosongkan dari daftar.', [
            'subject_type' => 'ad',
            'subject_label' => 'Iklan',
            'old_values' => ['Jumlah iklan' => count($ids)],
            'new_values' => ['Jumlah iklan' => 0],
        ]);

        $extra = ['message' => count($ids).' iklan dipindahkan ke sampah.'];
        if ($token !== null) {
            $extra['undo_action'] = route('admin.undo.restore', $token);
            $extra['undo_label'] = 'Pulihkan '.count($ids).' iklan';
        }

        return back()->with('toast', $this->activity->toast($log, 'deleted', $extra));
    }

    public function destroy(Ad $ad)
    {
        $name = $ad->name;
        $old = $this->adValues($ad);
        // Gambar sengaja tidak dihapus: undo harus mengembalikan iklan utuh.
        $ad->delete();
        $token = $this->undo->batch('ad', [$ad->id], ['names' => [$name]]);

        $log = $this->activity->log('ad_deleted', 'Iklan "'.$name.'" dipindahkan ke sampah.', [
            'subject_type' => 'ad',
            'subject_id' => $ad->id,
            'subject_label' => $name,
            'old_values' => $old,
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => 'Iklan "'.$name.'" dipindahkan ke sampah.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan 1 iklan',
        ]));
    }

    public function toggle(Ad $ad)
    {
        $oldStatus = $ad->status_label;
        $ad->update(['is_active' => ! $ad->is_active]);

        $log = $this->activity->log('ad_status', 'Iklan "'.$ad->name.'" '.($ad->is_active ? 'diaktifkan' : 'dinonaktifkan').'.', [
            'subject_type' => 'ad',
            'subject_id' => $ad->id,
            'subject_label' => $ad->name,
            'old_values' => ['Status' => $oldStatus],
            'new_values' => ['Status' => $ad->status_label],
            'changed_fields' => [[
                'field' => 'Status',
                'old' => $oldStatus,
                'new' => $ad->status_label,
            ]],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'updated', [
            'message' => 'Status iklan "'.$ad->name.'": '.$ad->status_label.'.',
        ]));
    }

    private function log(string $event, string $description, Ad $ad, array $old = [], array $extraNew = [], array $options = []): mixed
    {
        return $this->activity->log($event, $description, array_merge([
            'subject_type' => 'ad',
            'subject_id' => $ad->id,
            'subject_label' => $ad->name,
            'old_values' => $old,
            'new_values' => array_merge($this->adValues($ad), $extraNew),
        ], $options));
    }

    private function adValues(Ad $ad): array
    {
        return [
            'Nama' => $ad->name,
            'Slot' => $ad->slot,
            'Gambar' => $ad->image_path ?: '-',
            'URL' => $ad->target_url,
            'Ukuran' => $ad->width.'×'.$ad->height,
            'Mulai' => $ad->starts_at?->format('d M Y H:i') ?: '-',
            'Selesai' => $ad->ends_at?->format('d M Y H:i') ?: '-',
            'Prioritas' => (string) $ad->sort_order,
            'Status' => $ad->status_label,
        ];
    }

    private function validateAd(Request $request, bool $creating): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:80'],
            'slot' => ['required', Rule::in(Ad::SLOTS)],
            'image' => [Rule::requiredIf($creating), 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif,gif', 'max:5120'],
            'target_url' => ['required', 'url', 'max:1000', 'regex:/^https?:\/\//i'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
        $data = $request->validate($rules, [
            'image.required' => 'Gambar iklan wajib diunggah.',
            'image.mimes' => 'Format gambar harus JPEG, JPG, PNG, WebP, AVIF, atau GIF.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
            'name.max' => 'Nama iklan maksimal 80 karakter.',
            'target_url.max' => 'Tautan iklan maksimal 1000 karakter.',
            'target_url.regex' => 'Tautan iklan harus diawali http:// atau https://.',
            'ends_at.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);
        unset($data['image']);

        $result = [
            'name' => $data['name'],
            'slot' => $data['slot'],
            'target_url' => $data['target_url'],
            'starts_at' => $request->filled('starts_at') ? $request->date('starts_at') : null,
            'ends_at' => $request->filled('ends_at') ? $request->date('ends_at') : null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ];

        // Ukuran iklan mengikuti ukuran asli gambar, bukan input terpisah.
        if ($request->hasFile('image')) {
            [$result['width'], $result['height']] = $this->imageDimensions($request->file('image'), $data['slot']);
        }

        return $result;
    }

    /** Baca dimensi asli gambar; gunakan ukuran slot hanya jika berkas bukan gambar yang dapat dibaca. */
    private function imageDimensions($file, string $slot): array
    {
        $fallback = Ad::DEFAULT_SIZES[$slot] ?? [970, 90];
        $info = @getimagesize((string) ($file->getRealPath() ?: $file->getPathname()));

        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            return $fallback;
        }

        return [min((int) $info[0], 65535), min((int) $info[1], 65535)];
    }

    private function storeImage(Request $request): string
    {
        return $request->file('image')->store('ads', 'public');
    }
}
