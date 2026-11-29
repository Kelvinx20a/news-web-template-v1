<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Author;
use App\Models\User;
use Illuminate\Support\Str;

class AuthorProfile
{
    /**
     * Setiap akun redaksi otomatis punya profil penulis agar foto profil
     * muncul pada pilihan penulis artikel.
     *
     * Profil opsional: author_name, job_title, dan bio. Kunci yang tidak
     * dikirimkan tidak akan menimpa nilai yang sudah tersimpan.
     */
    public function sync(User $user, array $profile = []): Author
    {
        $author = Author::firstOrNew(['user_id' => $user->id]);
        $isNew = ! $author->exists;

        $name = $this->provided($profile, 'author_name')
            ? trim((string) $profile['author_name'])
            : '';
        $author->name = $name !== '' ? $name : $user->name;

        if ($isNew || $author->isDirty('name') || ! $author->slug) {
            $base = Str::slug($author->name) ?: 'penulis-'.$user->id;
            $slug = $base;
            $number = 2;
            while (Author::where('slug', $slug)->whereKeyNot($author->getKey() ?? 0)->exists()) {
                $slug = $base.'-'.($number++);
            }
            $author->slug = $slug;
        }

        if ($this->provided($profile, 'job_title')) {
            $jobTitle = trim((string) $profile['job_title']);
            $author->job_title = $jobTitle !== ''
                ? $jobTitle
                : $this->defaultJobTitle($user);
        } elseif (! $author->job_title) {
            $author->job_title = $this->defaultJobTitle($user);
        }

        if ($this->provided($profile, 'bio')) {
            $bio = trim((string) $profile['bio']);
            $author->bio = $bio !== '' ? $bio : null;
        }

        $author->save();

        return $author;
    }

    private function provided(array $profile, string $key): bool
    {
        return array_key_exists($key, $profile) && $profile[$key] !== null;
    }

    private function defaultJobTitle(User $user): string
    {
        return match ($user->role) {
            Role::ADMIN => 'Pemimpin Redaksi',
            Role::EDITOR => 'Redaktur',
            default => 'Penulis KRONIKA',
        };
    }
}
