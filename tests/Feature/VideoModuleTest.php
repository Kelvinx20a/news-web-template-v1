<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\UndoBatch;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCategory;
use App\Models\VideoTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class VideoModuleTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $type = 'internal'): User
    {
        return User::create([
            'name' => ucfirst($role).' '.$type,
            'email' => $role.'-'.$type.'-'.uniqid().'@kronika.test',
            'password' => 'password',
            'role' => $role,
            'account_type' => $type,
            'organization_name' => $type === 'external' ? 'Mitra Uji' : null,
            'is_active' => true,
        ]);
    }

    private function category(string $name = 'Budaya'): VideoCategory
    {
        return VideoCategory::create([
            'name' => $name,
            'slug' => strtolower($name).'-'.uniqid(),
            'is_active' => true,
        ]);
    }

    private function video(VideoCategory $category, string $title, string $youtubeId = 'dQw4w9WgXcQ', bool $active = true): Video
    {
        return Video::create([
            'video_category_id' => $category->id,
            'title' => $title,
            'slug' => strtolower(str_replace(' ', '-', $title)).'-'.uniqid(),
            'description' => 'Deskripsi '.$title,
            'source_type' => Video::SOURCE_YOUTUBE,
            'youtube_id' => $youtubeId,
            'is_active' => $active,
            'published_at' => now(),
        ]);
    }

    public function test_only_internal_admin_editor_can_manage_videos(): void
    {
        $editor = $this->makeUser('editor');
        $author = $this->makeUser('author');
        $external = $this->makeUser('editor', 'external');

        $this->actingAs($editor)->get(route('admin.videos.index'))->assertOk();
        $this->actingAs($editor)->get(route('admin.videos.create'))->assertOk();
        $this->actingAs($author)->get(route('admin.videos.index'))->assertForbidden();
        $this->actingAs($external)->get(route('admin.videos.index'))->assertForbidden();
        $this->actingAs($external)->post(route('admin.videos.store'), [])->assertForbidden();
    }

    public function test_video_is_youtube_only_and_accepts_link_or_id(): void
    {
        $editor = $this->makeUser('editor');
        $category = $this->category();

        $response = $this->actingAs($editor)->post(route('admin.videos.store'), [
            'title' => 'Siaran Budaya',
            'video_category_id' => $category->id,
            'source_type' => 'stream',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=30',
            'is_active' => 1,
        ])->assertRedirect();

        $video = Video::where('title', 'Siaran Budaya')->firstOrFail();
        $this->assertSame(Video::SOURCE_YOUTUBE, $video->source_type);
        $this->assertSame('dQw4w9WgXcQ', $video->youtube_id);
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $video->youtube_url);
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $video->embed_url);
        $this->assertSame('Budaya', $video->category->name);
        $response->assertSessionHas('toast.type', 'created');
        $this->assertDatabaseHas('activity_logs', ['action' => 'video_created', 'subject_id' => $video->id]);

        $this->actingAs($editor)->post(route('admin.videos.store'), [
            'title' => 'Tautan Pendek',
            'video_category_id' => $category->id,
            'youtube_url' => 'https://youtu.be/abcdefghijk',
        ])->assertRedirect();
        $this->assertSame('abcdefghijk', Video::where('title', 'Tautan Pendek')->firstOrFail()->youtube_id);

        $this->actingAs($editor)->post(route('admin.videos.store'), [
            'title' => 'ID Mentah',
            'video_category_id' => $category->id,
            'youtube_id' => 'aBcD-eFgHiJ',
        ])->assertRedirect();
        $this->assertSame('aBcD-eFgHiJ', Video::where('title', 'ID Mentah')->firstOrFail()->youtube_id);
    }

    public function test_video_validation_and_translations_ignore_legacy_upload_fields(): void
    {
        $editor = $this->makeUser('editor');
        $category = $this->category();

        $this->actingAs($editor)->post(route('admin.videos.store'), [
            'title' => 'Link salah',
            'video_category_id' => $category->id,
            'youtube_url' => 'bukan-link',
        ])->assertSessionHasErrors('youtube_url');

        $this->actingAs($editor)->post(route('admin.videos.store'), [
            'title' => 'Tanpa kategori',
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ])->assertSessionHasErrors('video_category_id');

        $this->actingAs($editor)->post(route('admin.videos.store'), [
            'title' => 'Kategori tidak ada',
            'video_category_id' => 999,
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ])->assertSessionHasErrors('video_category_id');

        $this->actingAs($editor)->post(route('admin.videos.store'), [
            'title' => 'Video Terjemahan',
            'video_category_id' => $category->id,
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'thumbnail' => UploadedFile::fake()->create('thumbnail.gif', 20, 'image/gif'),
            'duration_minutes' => 12,
            'translations' => [
                'en' => ['description' => '<p>English description</p>', 'is_ready' => 1],
                'zh' => ['description' => '', 'is_ready' => 1],
            ],
        ])->assertRedirect()->assertSessionHas('toast.type', 'created');

        $video = Video::where('title', 'Video Terjemahan')->firstOrFail();
        $this->assertNull($video->thumbnail_url);
        $this->assertNull($video->duration_minutes);
        $this->assertSame('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $video->poster_url);
        $this->assertDatabaseHas('video_translations', [
            'video_id' => $video->id,
            'locale' => 'en',
            'description' => 'English description',
            'is_ready' => 1,
        ]);
        $this->assertDatabaseMissing('video_translations', ['video_id' => $video->id, 'locale' => 'zh']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'video_created']);
    }

    public function test_separate_create_and_edit_forms_and_index_filters_work(): void
    {
        $editor = $this->makeUser('editor');
        $budaya = $this->category('Budaya');
        $olahraga = $this->category('Olahraga');
        $first = $this->video($budaya, 'Video Budaya');
        $second = $this->video($olahraga, 'Video Olahraga', 'abcdefghijk', false);

        $this->actingAs($editor)->get(route('admin.videos.create'))
            ->assertOk()
            ->assertSee('Video Baru')
            ->assertSee('name="youtube_url"', false)
            ->assertSee('translations[en][description]', false)
            ->assertDontSee('name="thumbnail"', false)
            ->assertDontSee('name="duration_minutes"', false);
        $this->actingAs($editor)->get(route('admin.videos.edit', $first))
            ->assertOk()->assertSee('Ubah Video')->assertSee('dQw4w9WgXcQ', false);

        $this->actingAs($editor)->get(route('admin.videos.index'))
            ->assertOk()
            ->assertViewHas('videos', fn ($videos) => $videos->total() === 2)
            ->assertSee('Video Budaya')
            ->assertSee('Video Olahraga');

        $this->actingAs($editor)->get(route('admin.videos.index', ['q' => 'Olahraga']))
            ->assertViewHas('videos', fn ($videos) => $videos->total() === 1)
            ->assertSee('Video Olahraga')
            ->assertDontSee('Video Budaya');

        $this->actingAs($editor)->get(route('admin.videos.index', ['category' => $budaya->id]))
            ->assertViewHas('videos', fn ($videos) => $videos->total() === 1)
            ->assertSee('Video Budaya');

        $this->actingAs($editor)->get(route('admin.videos.index', ['active' => '0']))
            ->assertViewHas('videos', fn ($videos) => $videos->total() === 1)
            ->assertSee('Video Olahraga')
            ->assertDontSee('Video Budaya');

        $this->actingAs($editor)->put(route('admin.videos.update', $first), [
            'title' => 'Video Budaya Edit',
            'video_category_id' => $budaya->id,
            'youtube_url' => 'https://www.youtube.com/shorts/abcdefghijk',
        ])->assertRedirect()->assertSessionHas('toast.type', 'updated');
        $this->assertSame('abcdefghijk', $first->fresh()->youtube_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'video_updated']);
    }

    public function test_category_can_be_added_from_video_form(): void
    {
        $editor = $this->makeUser('editor');

        $this->actingAs($editor)->postJson(route('admin.video-categories.store'), [
            'name' => 'Kategori Baru',
            'is_active' => true,
        ])->assertCreated()
            ->assertJsonPath('name', 'Kategori Baru')
            ->assertJsonPath('toast.type', 'created');

        $this->assertDatabaseHas('video_categories', ['name' => 'Kategori Baru']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'video_category_created']);
    }

    public function test_default_video_category_is_protected_and_deletion_moves_videos_to_it(): void
    {
        $editor = $this->makeUser('editor');
        $default = VideoCategory::default()->firstOrFail();
        $this->assertSame('Umum', $default->name);

        $this->actingAs($editor)->deleteJson(route('admin.video-categories.destroy', $default))
            ->assertStatus(422);

        $temporary = $this->category('Sementara');
        $video = $this->video($temporary, 'Video Pindahan');

        $this->actingAs($editor)->deleteJson(route('admin.video-categories.destroy', $temporary))
            ->assertOk()
            ->assertJsonPath('deleted', true)
            ->assertJsonPath('fallback_id', $default->id);

        $this->assertSame((int) $default->id, (int) $video->fresh()->video_category_id);
        $this->assertDatabaseMissing('video_categories', ['id' => $temporary->id]);
    }

    public function test_single_bulk_and_clear_delete_create_undo_batches(): void
    {
        $editor = $this->makeUser('editor');
        $category = $this->category();
        $first = $this->video($category, 'Video Satu');
        $second = $this->video($category, 'Video Dua');
        $third = $this->video($category, 'Video Tiga');

        $response = $this->actingAs($editor)->delete(route('admin.videos.destroy', $first))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'deleted')
            ->assertSessionHas('toast.undo_label', 'Pulihkan 1 video');

        $single = UndoBatch::where('module', 'video')->firstOrFail();
        $this->assertSame([$first->id], $single->ids);
        $response->assertSessionHas('toast.undo_action', route('admin.undo.restore', $single->token));
        $this->assertNotNull(Video::withTrashed()->find($first->id)->deleted_at);

        $this->post(route('admin.undo.restore', $single->token))->assertRedirect()
            ->assertSessionHas('toast.type', 'restored');
        $this->assertSame(3, Video::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'undo_restored']);

        $this->post(route('admin.videos.bulkDestroy'), ['ids' => [$first->id, $second->id]])
            ->assertRedirect()
            ->assertSessionHas('toast.undo_label', 'Pulihkan 2 video');
        $bulk = UndoBatch::where('module', 'video')->latest('id')->firstOrFail();
        $this->assertSame([$first->id, $second->id], $bulk->ids);
        $this->assertDatabaseHas('activity_logs', ['action' => 'video_bulk_deleted']);

        $this->post(route('admin.undo.restore', $bulk->token))->assertRedirect();
        $this->assertSame(3, Video::count());

        $this->delete(route('admin.videos.clear'))
            ->assertRedirect()
            ->assertSessionHas('toast.undo_label', 'Pulihkan 3 video');
        $this->assertSame(0, Video::count());
        $clear = UndoBatch::where('module', 'video')->latest('id')->firstOrFail();
        $this->assertSame([$first->id, $second->id, $third->id], $clear->ids);

        $this->post(route('admin.undo.restore', $clear->token))->assertRedirect();
        $this->assertSame(3, Video::count());
    }

    public function test_public_video_pages_use_youtube_embed_without_schedules(): void
    {
        $category = $this->category();
        $video = $this->video($category, 'Video Publik');

        $this->get(route('video.index'))->assertOk()->assertSee('Video Publik');
        $this->get(route('video.show', $video))
            ->assertOk()
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('Video Publik')
            ->assertDontSee('Jadwal tayang', false);
        $this->get('/')->assertOk()->assertSee('Video &amp; Siaran Langsung', false);

        VideoTranslation::create([
            'video_id' => $video->id,
            'locale' => 'en',
            'description' => 'English video description',
            'is_ready' => true,
        ]);
        $this->get(route('locale.switch', 'en'))->assertRedirect();
        $this->get(route('video.show', $video))
            ->assertOk()
            ->assertSee('English video description', false)
            ->assertDontSee('Deskripsi Video Publik', false);

        $this->get(route('locale.switch', 'id'))->assertRedirect();
        $this->get(route('video.show', $video))
            ->assertOk()
            ->assertSee('Deskripsi Video Publik', false);
    }

    public function test_activity_logs_are_created_for_video_actions(): void
    {
        $editor = $this->makeUser('editor');
        $category = $this->category();
        $video = $this->video($category, 'Video Aktivitas');

        $this->actingAs($editor)->put(route('admin.videos.update', $video), [
            'title' => 'Video Aktivitas Baru',
            'video_category_id' => $category->id,
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'video_updated',
            'subject_type' => 'video',
            'subject_id' => $video->id,
        ]);
        $this->assertTrue(ActivityLog::where('action', 'video_updated')->exists());
    }
}
