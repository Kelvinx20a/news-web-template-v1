<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AuthorProfile;
use App\Services\UndoManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request)
    {
        $users = User::with('author')
            ->latest()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($x) => $x->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')))
            ->paginate(20)
            ->withQueryString();

        $roles = collect(['author', 'editor', 'admin'])->map(fn (string $role) => [
            'value' => $role,
            'label' => ucfirst($role),
        ])->values();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $roles,
            'accountTypes' => [
                ['value' => 'internal', 'label' => 'Internal'],
                ['value' => 'external', 'label' => 'Eksternal'],
            ],
        ]);
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);

        $loginActions = ['login_success', 'login_failed', 'login_locked', 'logout'];
        $loginQuery = ActivityLog::query()
            ->whereIn('action', $loginActions)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere(function ($auth) use ($user) {
                        $auth->where('subject_type', 'auth')->where('subject_label', $user->email);
                    });
            });

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'account_type' => $user->account_type ?: User::ACCOUNT_INTERNAL,
            'organization_name' => $user->organization_name,
            'is_active' => $user->is_active,
            'author_name' => $user->author?->name,
            'author_job_title' => $user->author?->job_title,
            'author_bio' => $user->author?->bio,
            'avatar_url' => $user->avatar_url,
            'initials' => $user->initials,
            'history_stats' => [
                'login_success' => (clone $loginQuery)->where('action', 'login_success')->count(),
                'login_failed' => (clone $loginQuery)->whereIn('action', ['login_failed', 'login_locked'])->count(),
                'logout' => (clone $loginQuery)->where('action', 'logout')->count(),
                'last_login_at' => $user->last_login_at?->format('d M Y H:i') ?: '-',
            ],
            'login_history' => (clone $loginQuery)->latest()->take(20)->get()->map(fn (ActivityLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'title' => $this->activity->titleFor($log->action),
                'description' => $log->description,
                'created_at' => $log->created_at?->format('d M Y H:i'),
                'ip_address' => $log->ip_address ?: '-',
            ])->values()->all(),
            'activity_history' => ActivityLog::where('user_id', $user->id)
                ->latest()
                ->take(30)
                ->get()
                ->map(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'title' => $this->activity->titleFor($log->action),
                    'description' => $log->description,
                    'subject_label' => $log->subject_label ?: '-',
                    'created_at' => $log->created_at?->format('d M Y H:i'),
                ])->values()->all(),
        ]);
    }

    public function store(Request $request, AuthorProfile $authors)
    {
        $this->authorize('create', User::class);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,editor,author',
            'account_type' => 'nullable|in:internal,external',
            'organization_name' => 'nullable|string|max:120|required_if:account_type,external',
            'password' => 'required|string|min:8',
            'is_active' => 'nullable|boolean',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ] + $this->authorRules());
        $data['account_type'] = $data['account_type'] ?? User::ACCOUNT_INTERNAL;
        if ($data['account_type'] === User::ACCOUNT_EXTERNAL) {
            $data['role'] = 'editor';
        } else {
            $data['organization_name'] = null;
        }
        $data['is_active'] = $request->boolean('is_active');
        if ($request->hasFile('avatar')) {
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }
        unset($data['avatar']);
        foreach (array_keys($this->authorRules()) as $field) {
            unset($data[$field]);
        }
        $user = User::create($data);
        $authors->sync($user, $this->authorProfile($request));
        $log = $this->activity->log('user_created', 'Pengguna '.$user->name.' ditambahkan dengan peran '.$user->displayRole().'.', [
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'subject_label' => $user->name,
            'new_values' => $this->snapshot($user),
        ]);

        return back()->with('toast', $this->activity->toast($log, 'created'));
    }

    public function update(Request $request, User $user, AuthorProfile $authors)
    {
        $this->authorize('update', $user);
        abort_if($user->is(auth()->user()) && $request->role !== 'admin', 422, 'Admin aktif tidak dapat menurunkan role diri sendiri.');
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'role' => 'required|in:admin,editor,author',
            'account_type' => 'nullable|in:internal,external',
            'organization_name' => 'nullable|string|max:120|required_if:account_type,external',
            'password' => 'nullable|string|min:8',
            'is_active' => 'nullable|boolean',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ] + $this->authorRules());
        $data['account_type'] = $data['account_type'] ?? User::ACCOUNT_INTERNAL;
        if ($data['account_type'] === User::ACCOUNT_EXTERNAL) {
            $data['role'] = 'editor';
        } else {
            $data['organization_name'] = null;
        }
        $before = $this->snapshot($user);
        $data['is_active'] = $request->boolean('is_active');
        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }
        unset($data['avatar']);
        foreach (array_keys($this->authorRules()) as $field) {
            unset($data[$field]);
        }
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);
        $authors->sync($user, $this->authorProfile($request));
        $after = $this->snapshot($user->refresh());
        $changes = $this->activity->changedFields($before, $after);
        if (! empty($data['password'])) {
            $changes[] = ['field' => 'Kata sandi', 'old' => 'Tersimpan', 'new' => 'Diperbarui'];
        }
        $log = $this->activity->log('user_updated', $this->activity->describe($changes, 'Pengguna '.$user->name.' diperbarui'), [
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'subject_label' => $user->name,
            'old_values' => $before,
            'new_values' => $after,
            'changed_fields' => $changes,
            'notify_user_id' => $user->id,
        ]);

        return back()->with('toast', $this->activity->toast($log, 'updated'));
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ]);

        return $this->deleteUsers($request, $data['ids']);
    }

    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);
        abort_unless($user->id !== $request->user()->id, 403);
        abort_if($user->role === Role::ADMIN && User::where('role', 'admin')->where('is_active', true)->count() <= 1, 422, 'Admin aktif terakhir tidak dapat dihapus.');
        $name = $user->name;
        $before = $this->snapshot($user);
        // Foto profil sengaja disimpan agar undo dapat memulihkan akun utuh.
        $token = app(UndoManager::class)->batch('user', [$user->id]);
        $user->delete();
        $log = $this->activity->log('user_deleted', 'Pengguna '.$name.' dihapus.', [
            'subject_type' => 'user',
            'subject_id' => $user->id,
            'subject_label' => $name,
            'old_values' => $before,
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => 'Pengguna '.$name.' dihapus.',
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan pengguna',
        ]));
    }

    /**
     * Hapus banyak pengguna sekaligus, kecuali akun sendiri dan admin aktif terakhir.
     */
    private function deleteUsers(Request $request, array $ids)
    {
        $actor = $request->user();
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $activeAdmins = User::where('role', Role::ADMIN)->where('is_active', true)->count();
        $skipped = 0;
        $deletable = collect();

        foreach (User::whereIn('id', $ids)->get() as $target) {
            $isActiveAdmin = $target->role === Role::ADMIN && $target->is_active;
            if ($target->is($actor) || ! $actor->can('delete', $target) || ($isActiveAdmin && $activeAdmins <= 1)) {
                $skipped++;
                continue;
            }

            if ($isActiveAdmin) {
                $activeAdmins--;
            }
            $deletable->push($target);
        }

        if ($deletable->isEmpty()) {
            return back()->with('toast', [
                'type' => 'error',
                'area' => 'Pengguna',
                'title' => 'Tidak ada pengguna yang dihapus',
                'message' => $skipped > 0
                    ? $skipped.' pengguna dilewati (akun sendiri atau admin aktif terakhir).'
                    : 'Tidak ada pengguna yang boleh dihapus.',
            ]);
        }

        $deletedIds = $deletable->pluck('id')->all();
        $count = $deletable->count();
        $token = app(UndoManager::class)->batch('user', $deletedIds);
        User::whereIn('id', $deletedIds)->delete();

        $message = $count.' pengguna berhasil dihapus.';
        if ($skipped > 0) {
            $message .= ' '.$skipped.' dilewati (akun sendiri atau admin aktif terakhir).';
        }
        $log = $this->activity->log('user_bulk_deleted', $count.' pengguna dihapus.', [
            'subject_type' => 'user',
            'subject_label' => 'Beberapa pengguna',
            'old_values' => ['Nama' => $deletable->pluck('name')->take(5)->implode(', ')],
            'new_values' => ['Jumlah dihapus' => $count],
        ]);

        return back()->with('toast', $this->activity->toast($log, 'deleted', [
            'message' => $message,
            'undo_action' => route('admin.undo.restore', $token),
            'undo_label' => 'Pulihkan '.$count.' pengguna',
        ]));
    }

    private function authorRules(): array
    {
        return [
            'author_name' => ['nullable', 'string', 'max:120'],
            'author_job_title' => ['nullable', 'string', 'max:120'],
            'author_bio' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function authorProfile(Request $request): array
    {
        $profile = [];
        foreach (['author_name' => 'author_name', 'author_job_title' => 'job_title', 'author_bio' => 'bio'] as $input => $key) {
            if ($request->exists($input)) {
                $profile[$key] = $request->input($input);
            }
        }

        return $profile;
    }

    /**
     * Snapshot aman untuk log: tidak pernah memasukkan kata sandi atau token.
     *
     * @return array<string, string>
     */
    private function snapshot(User $user): array
    {
        return [
            'Nama' => $user->name,
            'Email' => $user->email,
            'Peran' => $user->displayRole(),
            'Tipe akun' => $user->isExternal() ? 'Eksternal' : 'Internal',
            'Organisasi' => $user->organization_name ?: '-',
            'Status' => $user->is_active ? 'Aktif' : 'Nonaktif',
        ];
    }
}
