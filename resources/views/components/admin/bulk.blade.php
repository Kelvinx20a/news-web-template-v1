@props([
    'action' => '',
    'clearAction' => null,
    'ids' => [],
    'label' => 'item',
    'total' => 0,
])

<div
    class="space-y-3"
    x-data="adminBulk({
        action: @js($action),
        clearAction: @js($clearAction),
        ids: @js(collect($ids)->map(fn ($id) => (string) $id)->values()->all()),
        label: @js($label),
        total: @js((int) $total),
    })"
>
    <div class="admin-bulk-toolbar" x-show="bulkMode" x-cloak x-transition.opacity.duration.180ms>
        <span class="admin-bulk-label">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
            <span x-text="selectedCount + ' dipilih'"></span>
        </span>
        <div class="admin-bulk-actions">
            <label class="admin-bulk-all">
                <input type="checkbox" :checked="allSelected" @change="toggleAll($event)">
                <span>Pilih semua</span>
            </label>
            <button class="admin-btn admin-btn-sm admin-btn-soft-red" type="button" @click="askBulk()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
                Hapus Terpilih
            </button>
            @if($clearAction)
                <button class="admin-btn admin-btn-sm admin-btn-danger" type="button" @click="askClear()">Kosongkan Semua</button>
            @endif
            <button class="admin-btn admin-btn-sm admin-btn-ghost" type="button" @click="clearSelection()">Batal pilih</button>
        </div>
    </div>

    {{ $slot }}

    <div class="modal-overlay" x-show="confirmOpen" x-cloak role="dialog" aria-modal="true" aria-labelledby="bulk-confirm-title">
        <div class="modal-backdrop" @click="closeConfirm()"></div>
        <div class="modal-panel max-w-md p-6 text-center" x-show="confirmOpen" @click.stop x-transition:enter="modal-card-enter" x-transition:enter-start="modal-card-start" x-transition:enter-end="modal-card-end" x-transition:leave="modal-card-leave" x-transition:leave-start="modal-card-leave-start" x-transition:leave-end="modal-card-leave-end">
            <button class="modal-close absolute right-4 top-4" type="button" aria-label="Tutup" @click="closeConfirm()">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div class="modal-icon bg-red-100 text-red-700">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 14h10l1-14M9 7V4h6v3"/></svg>
            </div>
            <h2 id="bulk-confirm-title" class="mt-4 font-serif text-2xl font-bold text-ink" x-text="confirmTitle"></h2>
            <p class="mt-2 text-sm text-ink-soft" x-text="confirmMessage"></p>
            <form class="mt-6 flex justify-center gap-3" method="POST" :action="confirmAction" data-loading-label="Menghapus...">
                @csrf
                <input type="hidden" name="_method" value="DELETE">
                <template x-for="id in confirmIds" :key="id">
                    <input type="hidden" name="ids[]" :value="id">
                </template>
                <button class="admin-btn admin-btn-ghost" type="button" @click="closeConfirm()">Batal</button>
                <button class="admin-btn admin-btn-danger" type="submit">Ya, Hapus</button>
            </form>
        </div>
    </div>
</div>
