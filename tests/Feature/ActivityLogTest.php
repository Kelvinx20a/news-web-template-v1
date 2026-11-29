<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Article;
use App\Models\Author;
use App\Models\Channel;
use App\Models\Notification;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, string $type = 'internal'): User
    {
        return User::create([
            'name' => ucfirst($role).' '.$type,
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'account_type' => $type,
            'organization_name' => $type === 'external' ? 'Mitra Uji' : null,
            'is_active' => true,
        ]);
    }

    private function makeArticle(User $owner, Channel $channel): Article
    {
        $author = Author::firstOrCreate(
            ['user_id' => $owner->id],
            ['name' => $owner->name, 'slug' => 'author-'.$owner->id]
        );

        return Article::create([
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'owner_id' => $owner->id,
            'title' => 'Judul Awal',
            'slug' => 'judul-awal-'.$owner->id,
            'body' => '<p>Isi awal</p>',
            'body_text' => 'Isi awal',
            'status' => 'draft',
        ]);
    }

    public function test_login_failure_success_and_logout_are_logged_without_password(): void
    {
        $user = $this->makeUser('editor', 'editor-log@kronika.test');

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'salah-sandi'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(ActivityLog::where('action', 'login_failed')->exists());

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/admin');
        $this->assertTrue(ActivityLog::where('action', 'login_success')->exists());

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertTrue(ActivityLog::where('action', 'logout')->exists());

        $this->assertFalse(ActivityLog::where('description', 'like', '%salah-sandi%')->exists());
        $this->assertFalse(ActivityLog::where('description', 'like', '%password%')->exists());
    }

    public function test_article_update_logs_detailed_old_and_new_values(): void
    {
        $channel = Channel::create(['name' => 'Nasional', 'slug' => 'nasional']);
        $owner = $this->makeUser('author', 'author-log@kronika.test');
        $editor = $this->makeUser('editor', 'editor-article@kronika.test');
        $article = $this->makeArticle($owner, $channel);

        $response = $this->actingAs($editor)->put(route('admin.articles.update', $article), [
            'title' => 'Judul Baru',
            'channel_id' => $channel->id,
            'author_id' => $article->author_id,
            'body' => '<p>Isi baru</p>',
            'status' => 'published',
        ]);
        $response->assertRedirect(route('admin.articles.index'));
        $response->assertSessionHas('toast.details');

        $log = ActivityLog::where('action', 'article_updated')->firstOrFail();
        $this->assertSame($editor->name, $log->actor_name);
        $this->assertSame('Editor', $log->actor_role);
        $this->assertSame('article', $log->subject_type);
        $this->assertSame((int) $article->id, (int) $log->subject_id);
        $this->assertNotNull($log->ip_address);

        $status = collect($log->changed_fields)->firstWhere('field', 'Status');
        $this->assertSame('Draf', $status['old']);
        $this->assertSame('Terbit', $status['new']);
        $this->assertSame('Judul Baru', $log->new_values['Judul'] ?? $log->new_values['title'] ?? null);
    }

    public function test_external_account_isolation_applies_to_notifications_and_activity_page(): void
    {
        $external = $this->makeUser('editor', 'external-log@kronika.test', 'external');
        $admin = $this->makeUser('admin', 'admin-log@kronika.test');
        $channel = Channel::create(['name' => 'Nasional', 'slug' => 'nasional']);
        $this->makeArticle($external, $channel);

        app(ActivityLogger::class)->log('channel_created', 'Kategori uji dibuat.', [
            'subject_type' => 'channel',
            'subject_label' => 'Uji',
        ]);

        $externalNotifications = Notification::visibleTo($external)->get();
        $adminNotifications = Notification::visibleTo($admin)->get();

        $this->assertTrue($externalNotifications->doesntContain('type', 'channel_created'));
        $this->assertTrue($adminNotifications->contains('type', 'channel_created'));
        $author = $this->makeUser('author', 'author-log@kronika.test');
        $this->actingAs($external)->get(route('admin.activity.index'))->assertForbidden();
        $this->actingAs($external)->get(route('admin.activity.show', 1))->assertForbidden();
        $this->actingAs($author)->get(route('admin.activity.index'))->assertForbidden();
    }

    public function test_activity_page_filters_and_paginates_logs(): void
    {
        $admin = $this->makeUser('admin', 'admin-filter@kronika.test');
        for ($i = 1; $i <= 25; $i++) {
            app(ActivityLogger::class)->log('login_failed', 'Percobaan uji '.$i, [
                'actor_name' => 'Uji '.$i,
                'subject_type' => 'auth',
                'notify' => false,
            ]);
        }
        app(ActivityLogger::class)->log('article_created', 'Artikel khusus dibuat.', [
            'user' => $admin,
            'subject_type' => 'article',
            'subject_label' => 'Artikel Khusus',
            'notify' => false,
        ]);

        $this->actingAs($admin)->get(route('admin.activity.index'))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->total() === 26 && $logs->perPage() === 20);

        $this->actingAs($admin)->get(route('admin.activity.index', ['action' => 'article_created']))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->total() === 1)
            ->assertSee('Artikel Khusus');

        $this->actingAs($admin)->get(route('admin.activity.index', ['user_id' => $admin->id]))
            ->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->total() === 1);

        $log = ActivityLog::where('action', 'article_created')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.activity.show', $log))
            ->assertOk()
            ->assertJsonPath('subject_label', 'Artikel Khusus');
    }

    public function test_password_is_never_written_to_activity_logs(): void
    {
        $admin = $this->makeUser('admin', 'admin-secure@kronika.test');
        $target = $this->makeUser('editor', 'target-secure@kronika.test');

        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'role' => 'editor',
            'account_type' => 'internal',
            'password' => 'rahasia-rahasia',
            'password_confirmation' => 'rahasia-rahasia',
        ])->assertRedirect();

        $this->assertFalse(ActivityLog::where('description', 'like', '%rahasia%')->exists());
        foreach (ActivityLog::all() as $log) {
            $payload = json_encode([
                $log->old_values,
                $log->new_values,
                $log->changed_fields,
            ]);
            $this->assertStringNotContainsString('rahasia-rahasia', (string) $payload);
        }
    }
}
