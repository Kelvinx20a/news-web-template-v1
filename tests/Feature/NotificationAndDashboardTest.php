<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Ad;
use App\Models\Article;
use App\Models\Author;
use App\Models\BreakingNews;
use App\Models\Channel;
use App\Models\Notification;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, string $type = 'internal'): User
    {
        return User::create([
            'name' => ucfirst($role).' '.$type.' '.substr($email, 0, 5),
            'email' => $email,
            'password' => 'password',
            'role' => $role,
            'account_type' => $type,
            'organization_name' => $type === 'external' ? 'Mitra Uji' : null,
            'is_active' => true,
        ]);
    }

    private function makeArticle(User $owner, Channel $channel, string $title): Article
    {
        $author = Author::firstOrCreate(
            ['user_id' => $owner->id],
            ['name' => $owner->name, 'slug' => 'author-'.$owner->id]
        );

        return Article::create([
            'channel_id' => $channel->id,
            'author_id' => $author->id,
            'owner_id' => $owner->id,
            'title' => $title,
            'slug' => 'artikel-'.md5($title),
            'body' => '<p>Isi</p>',
            'body_text' => 'Isi',
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    private function makeNotification(?User $owner, string $title, string $message, bool $read = false): Notification
    {
        return Notification::create([
            'user_id' => $owner?->id,
            'type' => 'article_updated',
            'title' => $title,
            'message' => $message,
            'data' => [
                'actor' => 'Aktor Uji',
                'actor_role' => 'Editor',
                'area' => 'Artikel',
                'subject' => 'Subjek Uji',
                'action' => $title,
                'url' => null,
                'changed_fields' => [],
            ],
            'read_at' => $read ? now()->subDay() : null,
        ]);
    }

    public function test_badge_counts_more_than_six_unread_notifications(): void
    {
        $admin = $this->makeUser('admin', 'admin-badge@kronika.test');
        for ($i = 1; $i <= 8; $i++) {
            $this->makeNotification(null, 'Notifikasi '.$i, 'Pesan '.$i);
        }

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('unreadCount', 8)
            ->assertSee('>8</b>', false);
    }

    public function test_notification_page_filters_unread_and_paginates_fifteen(): void
    {
        $admin = $this->makeUser('admin', 'admin-notif@kronika.test');
        $this->makeNotification(null, 'Lama 18', 'Notifikasi lama 18', true)->touch();
        $this->makeNotification(null, 'Lama 19', 'Notifikasi lama 19', true)->touch();
        Notification::query()->whereNotNull('read_at')->update(['created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);

        for ($i = 1; $i <= 17; $i++) {
            $this->makeNotification(null, 'Baru '.$i, 'Notifikasi baru '.$i);
        }

        $this->actingAs($admin)->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertViewHas('filter', 'all')
            ->assertViewHas('unreadCount', 17)
            ->assertViewHas('notifications', fn ($items) => $items->total() === 19
                && $items->perPage() === 15
                && $items->count() === 15)
            ->assertSee('Notifikasi baru 1')
            ->assertDontSee('Notifikasi lama 18');

        $this->actingAs($admin)->get(route('admin.notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertViewHas('filter', 'unread')
            ->assertViewHas('notifications', fn ($items) => $items->total() === 17
                && $items->perPage() === 15)
            ->assertDontSee('Notifikasi lama 18');

        $this->actingAs($admin)->get(route('admin.notifications.index', ['filter' => 'unread', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('notifications', fn ($items) => $items->total() === 17
                && $items->currentPage() === 2
                && $items->count() === 2);
    }

    public function test_read_actions_still_redirect_back_with_toast(): void
    {
        $admin = $this->makeUser('admin', 'admin-read@kronika.test');
        $first = $this->makeNotification(null, 'Satu', 'Notifikasi satu');
        $second = $this->makeNotification(null, 'Dua', 'Notifikasi dua');

        $this->from(route('admin.notifications.index'))
            ->actingAs($admin)
            ->post(route('admin.notifications.read', $first))
            ->assertRedirect(route('admin.notifications.index'))
            ->assertSessionHas('toast.type', 'updated')
            ->assertSessionHas('toast.area', 'Notifikasi')
            ->assertSessionHas('toast.title', 'Notifikasi ditandai dibaca');
        $this->assertNotNull($first->fresh()->read_at);

        $this->from(route('admin.notifications.index'))
            ->actingAs($admin)
            ->post(route('admin.notifications.readAll'))
            ->assertRedirect(route('admin.notifications.index'))
            ->assertSessionHas('toast.message', '1 notifikasi ditandai sudah dibaca.');
        $this->assertNotNull($second->fresh()->read_at);
    }

    public function test_dashboard_widgets_do_not_leak_internal_data_to_external_account(): void
    {
        $external = $this->makeUser('editor', 'external-dash@kronika.test', 'external');
        $admin = $this->makeUser('admin', 'admin-dash@kronika.test');
        $internalAuthor = $this->makeUser('author', 'author-dash@kronika.test');
        $channel = Channel::create(['name' => 'Nasional', 'slug' => 'nasional-dash']);

        $this->makeArticle($external, $channel, 'Artikel Eksternal');
        $this->makeArticle($internalAuthor, $channel, 'Artikel Rahasia');

        BreakingNews::create([
            'title' => 'Breaking Rahasia',
            'url' => 'https://example.test/rahasia',
            'sort_order' => 1,
        ]);

        $category = VideoCategory::create(['name' => 'Kategori Rahasia', 'slug' => 'kategori-rahasia']);
        Video::create([
            'video_category_id' => $category->id,
            'title' => 'Video Rahasia',
            'slug' => 'video-rahasia',
            'source_type' => 'youtube',
            'youtube_id' => 'abcdefghijk',
            'is_active' => true,
            'published_at' => now(),
        ]);

        Ad::create([
            'name' => 'Iklan Rahasia',
            'slot' => 'banner',
            'image_path' => 'ads/rahasia.png',
            'target_url' => 'https://example.test/iklan',
            'impressions' => 50,
            'clicks' => 5,
            'is_active' => true,
        ]);

        ActivityLog::create([
            'user_id' => $admin->id,
            'actor_name' => $admin->name,
            'actor_role' => 'Admin',
            'account_type' => 'internal',
            'action' => 'user_updated',
            'description' => 'Aktivitas Rahasia Admin',
            'subject_label' => 'Pengguna Rahasia',
        ]);
        ActivityLog::create([
            'user_id' => $external->id,
            'actor_name' => $external->name,
            'actor_role' => 'Editor Eksternal',
            'account_type' => 'external',
            'action' => 'article_updated',
            'description' => 'Aktivitas Milik Eksternal',
            'subject_label' => 'Artikel Eksternal',
        ]);

        $this->makeNotification(null, 'Notifikasi Global Rahasia', 'Hanya untuk internal.');
        $this->makeNotification($external, 'Notifikasi Milik Eksternal', 'Notifikasi ruang eksternal.');

        $response = $this->actingAs($external)->get(route('admin.dashboard'))->assertOk();

        $response->assertViewHas('canManageBreaking', false)
            ->assertViewHas('canManageContent', false)
            ->assertViewHas('breakingCount', null)
            ->assertViewHas('videoTotal', null)
            ->assertViewHas('adStats', null)
            ->assertViewHas('userStats', null)
            ->assertViewHas('total', 1)
            ->assertViewHas('activityRecent', fn ($logs) => $logs->count() === 1
                && $logs->first()->description === 'Aktivitas Milik Eksternal')
            ->assertViewHas('notifications', fn ($items) => $items->count() === 1
                && $items->first()->title === 'Notifikasi Milik Eksternal');

        $response->assertDontSee('Breaking Rahasia')
            ->assertDontSee('Kategori Rahasia')
            ->assertDontSee('Video Rahasia')
            ->assertDontSee('Iklan Rahasia')
            ->assertDontSee('Aktivitas Rahasia Admin')
            ->assertDontSee('Pengguna Rahasia')
            ->assertDontSee('Notifikasi Global Rahasia')
            ->assertSee('Aktivitas Milik Eksternal')
            ->assertSee('Notifikasi Milik Eksternal');
    }
}
