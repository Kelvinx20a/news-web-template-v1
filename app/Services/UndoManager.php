<?php

namespace App\Services;

use App\Models\UndoBatch;
use Illuminate\Support\Str;

class UndoManager
{
    public const MODULES = ['article', 'breaking_news', 'video', 'ad', 'user'];

    /**
     * Simpan sekumpulan ID yang baru dihapus agar bisa dipulihkan sekaligus.
     * Satu aksi hapus (satuan maupun bulk) selalu menghasilkan satu batch.
     */
    public function batch(string $module, array $ids, array $snapshot = []): string
    {
        abort_unless(in_array($module, self::MODULES, true), 422, 'Modul undo tidak dikenal.');

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $token = Str::uuid()->toString();

        UndoBatch::create([
            'token' => $token,
            'module' => $module,
            'user_id' => auth()->id(),
            'ids' => $ids,
            'snapshot' => $snapshot,
            'count' => count($ids),
        ]);

        return $token;
    }
}
