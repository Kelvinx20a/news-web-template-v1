<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AccountController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $before = $this->snapshot($user);
        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }
        unset($data['avatar']);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);
        $after = $this->snapshot($user->refresh());
        $changes = $this->activity->changedFields($before, $after);
        if (! empty($data['password'])) {
            $changes[] = ['field' => 'Kata sandi', 'old' => 'Tersimpan', 'new' => 'Diperbarui'];
        }
        $log = $this->activity->log('account_updated', $this->activity->describe($changes, 'Pengaturan akun '.$user->name.' diperbarui'), [
            'subject_type' => 'account',
            'subject_id' => $user->id,
            'subject_label' => $user->name,
            'old_values' => $before,
            'new_values' => $after,
            'changed_fields' => $changes,
            'notify_user_id' => $user->id,
        ]);

        return back()->with('toast', $this->activity->toast($log, 'updated'));
    }

    /**
     * @return array<string, string>
     */
    private function snapshot($user): array
    {
        return [
            'Nama' => $user->name,
            'Email' => $user->email,
            'Foto profil' => $user->avatar_path ? 'Diunggah' : 'Tidak ada',
        ];
    }
}
