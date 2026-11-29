<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Author;
use App\Models\Channel;
use App\Models\UndoBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReportAndUserHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, string $type = 'internal'): User
    {
        return User::create([
            'name' => ucfirst($role).' '.ucfirst($type).' '.substr(uniqid(), -5),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'account_type' => $type,
            'organization_name' => $type === User::ACCOUNT_EXTERNAL ? 'Mitra Uji' : null,
            'is_active' => true,
        ]);
    }

    private function makeChannel(): Channel
    {
        return Channel::create([
            'name' => 'Nasional '.substr(uniqid(), -5),
            'slug' => 'nasional-'.uniqid(),
            'is_active' => true,
            'show_in_menu' => true,
        ]);
    }

    private function makeArticle(User $owner, Channel $channel, string $title, string $status, string $createdAt): Article
    {
        $author = Author::firstOrCreate(
            ['user_id' => $owner->id],
            ['name' => $owner->name, 'slug' => 'author-'.$owner->id]
        );

        $article = Article::create([
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'owner_id' => $owner->id,
            'published_by_id' => $status === 'published' ? $owner->id : null,
            'title' => $title,
            'slug' => Str::slug($title).'-'.uniqid(),
            'body' => '<p>Isi artikel</p>',
            'body_text' => 'Isi artikel',
            'read_minutes' => 2,
            'status' => $status,
            'published_at' => $status === 'published' ? $createdAt : null,
        ]);

        DB::table('articles')->where('id', $article->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return $article->fresh();
    }

    private function makeActivity(User $user, string $action, string $description): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $user->id,
            'actor_name' => $user->name,
            'actor_role' => $user->displayRole(),
            'account_type' => $user->account_type,
            'action' => $action,
            'subject_type' => in_array($action, ['login_success', 'login_failed', 'login_locked', 'logout'], true) ? 'auth' : 'article',
            'subject_label' => in_array($action, ['login_success', 'login_failed', 'login_locked', 'logout'], true) ? $user->email : $description,
            'description' => $description,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
        ]);
    }

    public function test_user_detail_includes_login_and_activity_history(): void
    {
        $admin = $this->makeUser('admin', 'admin-history@kronika.test');
        $target = $this->makeUser('editor', 'target-history@kronika.test', User::ACCOUNT_EXTERNAL);
        $target->update(['last_login_at' => now()->subHours(2)]);

        $this->makeActivity($target, 'login_success', 'Berhasil masuk ke panel redaksi.');
        $this->makeActivity($target, 'login_failed', 'Percobaan masuk gagal.');
        $this->makeActivity($target, 'logout', 'Keluar dari panel redaksi.');
        $activity = $this->makeActivity($target, 'article_updated', 'Artikel uji diperbarui.');

        $response = $this->actingAs($admin)
            ->getJson(route('admin.users.edit', $target))
            ->assertOk();

        $response->assertJsonPath('history_stats.login_success', 1)
            ->assertJsonPath('history_stats.login_failed', 1)
            ->assertJsonPath('history_stats.logout', 1)
            ->assertJsonPath('history_stats.last_login_at', $target->fresh()->last_login_at->format('d M Y H:i'));

        $data = $response->json();
        $this->assertContains('login_success', array_column($data['login_history'], 'action'));
        $this->assertContains('logout', array_column($data['login_history'], 'action'));
        $this->assertSame('127.0.0.1', $data['login_history'][0]['ip_address']);
        $this->assertContains('article_updated', array_column($data['activity_history'], 'action'));
        $this->assertSame($activity->description, collect($data['activity_history'])->firstWhere('action', 'article_updated')['description']);
    }

    public function test_user_bulk_delete_skips_self_and_is_undoable(): void
    {
        $admin = $this->makeUser('admin', 'admin-bulk@kronika.test');
        $editor = $this->makeUser('editor', 'editor-bulk@kronika.test');
        $author = $this->makeUser('author', 'author-bulk@kronika.test');

        $this->actingAs($admin)->post(route('admin.users.bulkDestroy'), [
            'ids' => [$admin->id, $editor->id, $author->id],
        ])->assertRedirect()
            ->assertSessionHas('toast.type', 'deleted')
            ->assertSessionHas('toast.message', '2 pengguna berhasil dihapus. 1 dilewati (akun sendiri atau admin aktif terakhir).');

        $this->assertNotNull(User::withTrashed()->find($editor->id)->deleted_at);
        $this->assertNotNull(User::withTrashed()->find($author->id)->deleted_at);
        $this->assertNull(User::withTrashed()->find($admin->id)->deleted_at);
        $this->assertDatabaseHas('undo_batches', ['module' => 'user', 'count' => 2, 'user_id' => $admin->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user_bulk_deleted']);

        $token = UndoBatch::where('module', 'user')->firstOrFail()->token;
        $this->post(route('admin.undo.restore', $token))->assertRedirect()
            ->assertSessionHas('toast.type', 'restored');
        $this->assertSame(3, User::count());
    }

    public function test_user_bulk_delete_without_eligible_account_returns_error_toast(): void
    {
        $admin = $this->makeUser('admin', 'admin-self-only@kronika.test');

        $this->actingAs($admin)->post(route('admin.users.bulkDestroy'), [
            'ids' => [$admin->id],
        ])->assertRedirect()
            ->assertSessionHas('toast.type', 'error')
            ->assertSessionHas('toast.title', 'Tidak ada pengguna yang dihapus');

        $this->assertNull(User::withTrashed()->find($admin->id)->deleted_at);
        $this->assertSame(0, UndoBatch::count());
    }

    public function test_last_active_admin_is_not_bulk_deleted(): void
    {
        $admin = $this->makeUser('admin', 'admin-last@kronika.test');
        $other = $this->makeUser('admin', 'admin-other@kronika.test');

        $this->actingAs($admin)->post(route('admin.users.bulkDestroy'), ['ids' => [$other->id]])
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'deleted');
        $this->assertNotNull(User::withTrashed()->find($other->id)->deleted_at);

        $this->post(route('admin.users.bulkDestroy'), ['ids' => [$admin->id]])
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'error');
        $this->assertNull(User::withTrashed()->find($admin->id)->deleted_at);
    }

    public function test_user_form_syncs_author_identity_and_unique_slug(): void
    {
        $admin = $this->makeUser('admin', 'admin-author-form@kronika.test');
        $email = 'penulis-author-form@kronika.test';

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Nama Akun Uji',
            'email' => $email,
            'role' => 'author',
            'password' => 'password',
            'is_active' => 1,
            'author_name' => 'Nama Pena Uji',
            'author_job_title' => 'Kolumnis',
            'author_bio' => 'Bio penulis uji.',
        ])->assertRedirect();

        $user = User::where('email', $email)->firstOrFail();
        $author = $user->author()->firstOrFail();
        $this->assertSame('Nama Pena Uji', $author->name);
        $this->assertSame('Kolumnis', $author->job_title);
        $this->assertSame('Bio penulis uji.', $author->bio);
        $this->assertSame('nama-pena-uji', $author->slug);

        $this->actingAs($admin)->put(route('admin.users.update', $user), [
            'name' => 'Nama Akun Uji',
            'email' => $email,
            'role' => 'author',
            'is_active' => 1,
            'author_name' => 'Nama Pena Uji',
            'author_job_title' => 'Redaktur',
            'author_bio' => 'Bio yang diperbarui.',
        ])->assertRedirect();
        $this->assertSame('nama-pena-uji', $user->author()->firstOrFail()->slug);
        $this->assertSame('Redaktur', $user->author()->firstOrFail()->job_title);
        $this->assertSame('Bio yang diperbarui.', $user->author()->firstOrFail()->bio);

        $this->put(route('admin.users.update', $user), [
            'name' => 'Nama Akun Uji',
            'email' => $email,
            'role' => 'author',
            'is_active' => 1,
            'author_name' => 'Nama Pena Baru',
            'author_job_title' => 'Redaktur',
            'author_bio' => 'Bio yang diperbarui.',
        ])->assertRedirect();
        $this->assertSame('nama-pena-baru', $user->author()->firstOrFail()->slug);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Nama Pena Baru')
            ->assertSee('Redaktur');

        $this->post(route('admin.users.store'), [
            'name' => 'Akun Kedua',
            'email' => 'penulis-kedua@kronika.test',
            'role' => 'author',
            'password' => 'password',
            'is_active' => 1,
            'author_name' => 'Nama Pena Baru',
        ])->assertRedirect();
        $this->assertSame('nama-pena-baru-2', Author::where('name', 'Nama Pena Baru')->latest('id')->firstOrFail()->slug);
    }

    public function test_reports_are_limited_to_internal_admin_and_editor(): void
    {
        $admin = $this->makeUser('admin', 'admin-report@kronika.test');
        $editor = $this->makeUser('editor', 'editor-report@kronika.test');
        $author = $this->makeUser('author', 'author-report@kronika.test');
        $external = $this->makeUser('editor', 'external-report@kronika.test', User::ACCOUNT_EXTERNAL);

        foreach ([$admin, $editor] as $user) {
            $this->actingAs($user)->get(route('admin.reports.index'))->assertOk();
            $this->actingAs($user)->get(route('admin.reports.csv'))->assertOk();
            $this->actingAs($user)->get(route('admin.reports.print'))->assertOk();
        }

        foreach ([$author, $external] as $user) {
            $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.reports.csv'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.reports.print'))->assertForbidden();
        }
    }

    public function test_report_filters_article_status_date_owner_and_user_type(): void
    {
        $admin = $this->makeUser('admin', 'admin-filter@kronika.test');
        $owner = $this->makeUser('editor', 'owner-filter@kronika.test');
        $other = $this->makeUser('editor', 'other-filter@kronika.test', User::ACCOUNT_EXTERNAL);
        $channel = $this->makeChannel();

        $this->makeArticle($owner, $channel, 'Laporan Terbit Filter', 'published', '2026-11-20 09:00:00');
        $this->makeArticle($owner, $channel, 'Laporan Draf Filter', 'draft', '2026-11-22 09:00:00');
        $this->makeArticle($owner, $channel, 'Laporan Lama Filter', 'review', '2026-11-01 09:00:00');
        $this->makeArticle($other, $channel, 'Laporan Eksternal Filter', 'published', '2026-11-21 09:00:00');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'type' => 'articles',
                'status' => 'published',
                'date_from' => '2026-11-15',
                'date_to' => '2026-11-30',
                'user_id' => $owner->id,
            ]))
            ->assertOk()
            ->assertSee('Laporan Terbit Filter')
            ->assertDontSee('Laporan Draf Filter')
            ->assertDontSee('Laporan Lama Filter')
            ->assertDontSee('Laporan Eksternal Filter');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'type' => 'users',
                'account_type' => User::ACCOUNT_EXTERNAL,
                'q' => 'other-filter',
            ]))
            ->assertOk()
            ->assertSee('other-filter@kronika.test')
            ->assertDontSee('owner-filter@kronika.test');
    }

    public function test_csv_export_and_print_ready_report_render_expected_columns(): void
    {
        $admin = $this->makeUser('admin', 'admin-export@kronika.test');
        $owner = $this->makeUser('editor', 'owner-export@kronika.test');
        $channel = $this->makeChannel();
        $this->makeArticle($owner, $channel, 'Laporan Cetak', 'published', '2026-11-24 09:00:00');

        $csv = $this->actingAs($admin)
            ->get(route('admin.reports.csv', ['type' => 'articles']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringContainsString('Tanggal,Judul,Kategori,Penulis,Pemilik,Status,Diterbitkan,Dilihat', $csv);
        $this->assertStringContainsString('Laporan Cetak', $csv);

        $usersCsv = $this->actingAs($admin)
            ->get(route('admin.reports.csv', ['type' => 'users']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Tanggal,Nama,Email,Peran,"Tipe Akun",Organisasi,Status,"Jumlah Artikel","Login Terakhir"', $usersCsv);

        $this->actingAs($admin)
            ->get(route('admin.reports.print', ['type' => 'articles']))
            ->assertOk()
            ->assertSee('Laporan Artikel')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('Laporan Cetak');
    }
}
